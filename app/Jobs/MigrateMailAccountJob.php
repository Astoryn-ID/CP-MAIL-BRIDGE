<?php

namespace App\Jobs;

use App\Models\MailMigrationAccount;
use App\Services\MailMigrationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MigrateMailAccountJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $accountId;
    
    /**
     * Disable job timeout to accommodate very large mailboxes.
     */
    public int $timeout = 0;

    /**
     * Number of times to attempt the job.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(int $accountId)
    {
        $this->accountId = $accountId;
    }

    /**
     * Execute the job.
     */
    public function handle(MailMigrationService $migrationService): void
    {
        $account = MailMigrationAccount::find($this->accountId);
        if (!$account) {
            Log::error("MigrateMailAccountJob: Account not found with ID {$this->accountId}");
            return;
        }

        // Only run if the account is not already running
        if ($account->status === 'running') {
            Log::info("MigrateMailAccountJob: Account {$account->email} is already migrating.");
            return;
        }

        try {
            $migrationService->migrateAccount($account);
        } catch (Exception $e) {
            Log::error("MigrateMailAccountJob failed for Account ID {$this->accountId}: " . $e->getMessage());
            
            $account->update([
                'status' => 'failed',
                'last_error' => 'Job execution failure: ' . $e->getMessage(),
                'finished_at' => now(),
            ]);
            
            $migrationService->updateBatchProgress($account->batch);
        }
    }
}
