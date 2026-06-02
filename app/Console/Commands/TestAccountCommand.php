<?php

namespace App\Console\Commands;

use App\Models\MailMigrationAccount;
use App\Services\ImapMailClient;
use Illuminate\Console\Command;

class TestAccountCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mailbridge:test-account {accountId : The ID of the migration account}';

    /**
     * The console command description.
     */
    protected $description = 'Test connection credentials to both source and target IMAP servers for a single account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $accountId = $this->argument('accountId');
        $account = MailMigrationAccount::find($accountId);

        if (!$account) {
            $this->error("Migration account with ID {$accountId} not found.");
            return Command::FAILURE;
        }

        $batch = $account->batch;

        $this->info("Testing connection credentials for {$account->email}...");

        $sourceSuccess = false;
        $targetSuccess = false;

        // Test Source
        $this->line("Connecting to SOURCE: {$batch->old_host}:{$batch->old_port} (SSL: " . ($batch->old_ssl ? 'Yes' : 'No') . ")...");
        try {
            $client = new ImapMailClient();
            $client->connect(
                $batch->old_host,
                $batch->old_port,
                $batch->old_ssl,
                $account->email,
                $account->source_password,
                ''
            );
            $this->info("SOURCE: Connection Successful!");
            $sourceSuccess = true;
            $client->close();
        } catch (\Exception $e) {
            $this->error("SOURCE CONNECTION FAILED: " . $e->getMessage());
        }

        // Test Target
        $this->line("Connecting to TARGET: {$batch->new_host}:{$batch->new_port} (SSL: " . ($batch->new_ssl ? 'Yes' : 'No') . ")...");
        try {
            $client = new ImapMailClient();
            $client->connect(
                $batch->new_host,
                $batch->new_port,
                $batch->new_ssl,
                $account->email,
                $account->target_password,
                ''
            );
            $this->info("TARGET: Connection Successful!");
            $targetSuccess = true;
            $client->close();
        } catch (\Exception $e) {
            $this->error("TARGET CONNECTION FAILED: " . $e->getMessage());
        }

        if ($sourceSuccess && $targetSuccess) {
            $this->info("\nSUCCESS: All credentials validated. Account is ready for migration!");
            $account->update([
                'status' => 'pending',
                'last_error' => null
            ]);
            return Command::SUCCESS;
        } else {
            $this->error("\nFAILURE: One or both IMAP server connections failed.");
            $account->update([
                'status' => 'failed',
                'last_error' => 'CLI Test connection failed.'
            ]);
            return Command::FAILURE;
        }
    }
}
