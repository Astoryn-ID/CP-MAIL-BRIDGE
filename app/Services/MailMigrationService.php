<?php

namespace App\Services;

use App\Models\MailMigrationAccount;
use App\Models\MailMigrationBatch;
use App\Models\MailMigrationLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class MailMigrationService
{
    protected ImapMailClient $sourceClient;
    protected ImapMailClient $targetClient;

    public function __construct(ImapMailClient $sourceClient, ImapMailClient $targetClient)
    {
        $this->sourceClient = $sourceClient;
        $this->targetClient = $targetClient;
    }

    /**
     * Migrate a single mailbox account.
     */
    public function migrateAccount(MailMigrationAccount $account): void
    {
        $batch = $account->batch;

        // Set account as running
        $account->update([
            'status' => 'running',
            'started_at' => Carbon::now(),
            'last_error' => null,
        ]);

        // Ensure batch status is updated to running if it was pending/failed
        if (in_array($batch->status, ['pending', 'failed'])) {
            $batch->update([
                'status' => 'running',
                'started_at' => $batch->started_at ?? Carbon::now(),
            ]);
        }

        try {
            // Connect to source
            $this->sourceClient->connect(
                $batch->old_host,
                $batch->old_port,
                $batch->old_ssl,
                $account->email,
                $account->source_password
            );
        } catch (Exception $e) {
            $errorMsg = "Source connection error: " . $e->getMessage();
            $account->update([
                'status' => 'failed',
                'last_error' => $errorMsg,
                'finished_at' => Carbon::now(),
            ]);
            $this->updateBatchProgress($batch);
            return;
        }

        try {
            // Connect to target
            $this->targetClient->connect(
                $batch->new_host,
                $batch->new_port,
                $batch->new_ssl,
                $account->email,
                $account->target_password
            );
        } catch (Exception $e) {
            $this->sourceClient->close();
            $errorMsg = "Target connection error: " . $e->getMessage();
            $account->update([
                'status' => 'failed',
                'last_error' => $errorMsg,
                'finished_at' => Carbon::now(),
            ]);
            $this->updateBatchProgress($batch);
            return;
        }

        try {
            // Retrieve folders from source
            $folders = $this->sourceClient->listFolders();
            
            // First pass: scan folders and count messages to estimate progress
            $totalMessages = 0;
            $folderMessages = [];
            foreach ($folders as $folder) {
                $uids = $this->sourceClient->getMessageUids($folder);
                $count = count($uids);
                $totalMessages += $count;
                $folderMessages[$folder] = $uids;
            }

            $account->update(['total_messages' => $totalMessages]);
            $this->updateBatchProgress($batch);

            // Re-connect and migrate folder by folder
            foreach ($folders as $folder) {
                $uids = $folderMessages[$folder] ?? [];
                if (empty($uids)) {
                    continue;
                }

                $targetFolder = $this->mapFolder($folder);
                
                // Ensure target folder exists
                if (!$this->targetClient->folderExists($targetFolder)) {
                    $created = $this->targetClient->createFolder($targetFolder);
                    if (!$created) {
                        $this->writeLog($account, $folder, null, null, 'failed', "Failed to create target folder: {$targetFolder}");
                        $account->increment('failed_messages', count($uids));
                        $this->updateAccountProgress($account);
                        continue;
                    }
                }

                // Select target folder in client
                try {
                    $this->targetClient->reconnect($targetFolder);
                } catch (Exception $e) {
                    $this->writeLog($account, $folder, null, null, 'failed', "Failed to open target folder: {$targetFolder}. " . $e->getMessage());
                    $account->increment('failed_messages', count($uids));
                    $this->updateAccountProgress($account);
                    continue;
                }

                // Process in chunks
                $chunkSize = config('mailbridge.chunk_size', 100);
                $chunks = array_chunk($uids, $chunkSize);

                foreach ($chunks as $chunk) {
                    // Reconnect source to current folder
                    $this->sourceClient->reconnect($folder);

                    foreach ($chunk as $uid) {
                        try {
                            // 1. Fast local skip check by UID (0 network requests!)
                            $existsByUid = MailMigrationLog::where('account_id', $account->id)
                                ->where('folder', $folder)
                                ->where('source_uid', $uid)
                                ->where('status', 'success')
                                ->exists();

                            if ($existsByUid) {
                                $this->writeLog($account, $folder, $uid, null, 'skipped');
                                $account->increment('skipped_messages');
                                continue;
                            }

                            // 2. Fetch raw RFC822 message (1 network request)
                            $rawMessage = $this->sourceClient->getRawMessageByUid($uid);
                            
                            // Extract Message-ID locally in PHP from raw headers to save a network request
                            $messageId = null;
                            if (preg_match('/^Message-ID:\s*(<[^>]+>)/mi', $rawMessage, $matches)) {
                                $messageId = trim($matches[1]);
                            }

                            // 3. Fallback local skip check by Message-ID (0 network requests!)
                            if ($messageId) {
                                $existsByMsgId = MailMigrationLog::where('account_id', $account->id)
                                    ->where('folder', $folder)
                                    ->where('message_id', $messageId)
                                    ->where('status', 'success')
                                    ->exists();

                                if ($existsByMsgId) {
                                    $this->writeLog($account, $folder, $uid, $messageId, 'skipped');
                                    $account->increment('skipped_messages');
                                    continue;
                                }
                            }
                            
                            // 4. Append message to target folder (1 network request)
                            $appended = $this->targetClient->appendRawMessage($targetFolder, $rawMessage);

                            if ($appended) {
                                $this->writeLog($account, $folder, $uid, $messageId, 'success');
                                $account->increment('migrated_messages');
                            } else {
                                throw new Exception("Append operation returned false");
                            }

                        } catch (Exception $e) {
                            $this->writeLog($account, $folder, $uid, $messageId ?? null, 'failed', $e->getMessage());
                            $account->increment('failed_messages');
                            
                            // Log warning internally
                            Log::warning("Failed migrating message. Account: {$account->email}, Folder: {$folder}, UID: {$uid}. Error: " . $e->getMessage());
                        }

                        // Update progress on each message or chunk to provide active visual feedback
                        $this->updateAccountProgress($account);
                    }
                }
            }

            // Finished processing all folders
            $finalStatus = 'completed';
            if ($account->failed_messages > 0) {
                $finalStatus = ($account->migrated_messages > 0) ? 'partial' : 'failed';
            }

            $account->update([
                'status' => $finalStatus,
                'finished_at' => Carbon::now(),
            ]);

        } catch (Exception $e) {
            $account->update([
                'status' => 'failed',
                'last_error' => 'Fatal migration error: ' . $e->getMessage(),
                'finished_at' => Carbon::now(),
            ]);
        } finally {
            $this->sourceClient->close();
            $this->targetClient->close();
            $this->updateBatchProgress($batch);
        }
    }

    /**
     * Determine if a message should be skipped.
     */
    public function shouldSkip(MailMigrationAccount $account, string $folder, string $uid, ?string $messageId): bool
    {
        // 1. Check exact combination: account_id + folder + source_uid for success
        $existsByUid = MailMigrationLog::where('account_id', $account->id)
            ->where('folder', $folder)
            ->where('source_uid', $uid)
            ->where('status', 'success')
            ->exists();

        if ($existsByUid) {
            return true;
        }

        // 2. Check exact combination: account_id + folder + message_id for success
        if ($messageId) {
            $existsByMsgId = MailMigrationLog::where('account_id', $account->id)
                ->where('folder', $folder)
                ->where('message_id', $messageId)
                ->where('status', 'success')
                ->exists();

            if ($existsByMsgId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Map folder names standard.
     */
    protected function mapFolder(string $folder): string
    {
        $mappings = [
            'inbox' => 'INBOX',
            'sent items' => 'Sent',
            'sent' => 'Sent',
            'draft' => 'Drafts',
            'drafts' => 'Drafts',
            'deleted items' => 'Trash',
            'trash' => 'Trash',
            'junk' => 'Spam',
            'spam' => 'Spam',
        ];

        $lowerFolder = strtolower(trim($folder));
        if (array_key_exists($lowerFolder, $mappings)) {
            return $mappings[$lowerFolder];
        }

        return $folder;
    }

    /**
     * Write migration log.
     */
    public function writeLog(MailMigrationAccount $account, string $folder, ?string $uid, ?string $messageId, string $status, ?string $errorMessage = null): void
    {
        MailMigrationLog::create([
            'batch_id' => $account->batch_id,
            'account_id' => $account->id,
            'folder' => $folder,
            'source_uid' => $uid,
            'message_id' => $messageId,
            'status' => $status,
            'error_message' => $errorMessage ? substr($errorMessage, 0, 1000) : null,
        ]);
    }

    /**
     * Update account counters in DB.
     */
    public function updateAccountProgress(MailMigrationAccount $account): void
    {
        // Re-calculate based on actual logs to ensure accuracy
        $migrated = MailMigrationLog::where('account_id', $account->id)->where('status', 'success')->count();
        $failed = MailMigrationLog::where('account_id', $account->id)->where('status', 'failed')->count();
        $skipped = MailMigrationLog::where('account_id', $account->id)->where('status', 'skipped')->count();

        $account->update([
            'migrated_messages' => $migrated,
            'failed_messages' => $failed,
            'skipped_messages' => $skipped,
        ]);

        $this->updateBatchProgress($account->batch);
    }

    /**
     * Update overall batch metrics.
     */
    public function updateBatchProgress(MailMigrationBatch $batch): void
    {
        $accounts = $batch->accounts;
        
        $totalAccounts = $accounts->count();
        $completedAccounts = $accounts->where('status', 'completed')->count();
        $failedAccounts = $accounts->where('status', 'failed')->count();
        
        // Sum up messages across all accounts in the batch
        $totalMessages = $accounts->sum('total_messages');
        $migratedMessages = $accounts->sum('migrated_messages');
        $failedMessages = $accounts->sum('failed_messages');

        // Determine batch status based on account statuses
        $status = 'running';
        $runningCount = $accounts->where('status', 'running')->count();
        $pendingCount = $accounts->where('status', 'pending')->count();

        if ($runningCount == 0 && $pendingCount == 0) {
            // All accounts finished processing
            if ($completedAccounts == $totalAccounts) {
                $status = 'completed';
            } elseif ($failedAccounts == $totalAccounts) {
                $status = 'failed';
            } else {
                $status = 'partial';
            }
            
            // Set finished_at if not set yet
            if (!$batch->finished_at) {
                $batch->finished_at = Carbon::now();
            }
        }

        $batch->update([
            'status' => $status,
            'total_accounts' => $totalAccounts,
            'completed_accounts' => $completedAccounts,
            'failed_accounts' => $failedAccounts,
            'total_messages' => $totalMessages,
            'migrated_messages' => $migratedMessages,
            'failed_messages' => $failedMessages,
        ]);
    }
}
