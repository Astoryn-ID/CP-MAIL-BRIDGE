<?php

namespace App\Console\Commands;

use App\Jobs\MigrateMailAccountJob;
use App\Models\MailMigrationBatch;
use App\Services\MailMigrationService;
use Illuminate\Console\Command;

class MigrateBatchCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mailbridge:migrate-batch 
                            {batchId : The ID of the migration batch}
                            {--sync : Run accounts synchronously in sequence instead of dispatching to queue}';

    /**
     * The console command description.
     */
    protected $description = 'Run email migration for all pending/failed/partial accounts in a batch';

    /**
     * Execute the console command.
     */
    public function handle(MailMigrationService $migrationService): int
    {
        $batchId = $this->argument('batchId');
        $batch = MailMigrationBatch::find($batchId);

        if (!$batch) {
            $this->error("Migration batch with ID {$batchId} not found.");
            return Command::FAILURE;
        }

        $accounts = $batch->accounts()
            ->whereIn('status', ['pending', 'failed', 'partial'])
            ->get();

        if ($accounts->isEmpty()) {
            $this->info("No pending, failed, or partial accounts found in batch '{$batch->batch_name}'.");
            return Command::SUCCESS;
        }

        $this->info("Found " . $accounts->count() . " accounts to migrate in batch '{$batch->batch_name}'.");

        $batch->update([
            'status' => 'running',
            'started_at' => $batch->started_at ?? now(),
        ]);

        if ($this->option('sync')) {
            $this->warn("Running migration SYNCHRONOUSLY. This terminal session will block until completion.");
            
            foreach ($accounts as $index => $account) {
                $this->info("[" . ($index + 1) . "/" . $accounts->count() . "] Migrating account: {$account->email}");
                
                try {
                    $migrationService->migrateAccount($account);
                    
                    // Refresh and check final status
                    $account->refresh();
                    if ($account->status === 'completed') {
                        $this->info("SUCCESS: {$account->email}");
                    } else {
                        $this->error("FAILED/PARTIAL: {$account->email} - Errors: " . $account->last_error);
                    }
                } catch (\Exception $e) {
                    $this->error("Fatal error migrating {$account->email}: " . $e->getMessage());
                }
            }
            $this->info("Synchronous batch migration completed.");
        } else {
            $this->info("Dispatching accounts to the queue background workers...");
            foreach ($accounts as $account) {
                $account->update(['status' => 'pending']);
                MigrateMailAccountJob::dispatch($account->id);
                $this->line("Dispatched queue job for account: {$account->email}");
            }
            $this->info("All accounts dispatched. Run 'php artisan queue:work --timeout=0' to process.");
        }

        return Command::SUCCESS;
    }
}
