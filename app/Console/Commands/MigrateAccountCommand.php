<?php

namespace App\Console\Commands;

use App\Models\MailMigrationAccount;
use App\Services\MailMigrationService;
use Illuminate\Console\Command;

class MigrateAccountCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mailbridge:migrate-account {accountId : The ID of the migration account}';

    /**
     * The console command description.
     */
    protected $description = 'Migrate a single email account synchronously in terminal';

    /**
     * Execute the console command.
     */
    public function handle(MailMigrationService $migrationService): int
    {
        $accountId = $this->argument('accountId');
        $account = MailMigrationAccount::find($accountId);

        if (!$account) {
            $this->error("Migration account with ID {$accountId} not found.");
            return Command::FAILURE;
        }

        $this->info("Starting migration for mailbox: {$account->email}");
        $this->line("Source server: {$account->batch->old_host}");
        $this->line("Target server: {$account->batch->new_host}");

        try {
            $migrationService->migrateAccount($account);
            
            // Reload and report results
            $account->refresh();
            if ($account->status === 'completed') {
                $this->info("COMPLETED: Mailbox {$account->email} migrated successfully.");
                $this->line("Messages: {$account->migrated_messages} migrated, {$account->skipped_messages} skipped, {$account->failed_messages} failed.");
                return Command::SUCCESS;
            } elseif ($account->status === 'partial') {
                $this->warn("PARTIAL: Mailbox {$account->email} migrated with errors.");
                $this->line("Messages: {$account->migrated_messages} migrated, {$account->skipped_messages} skipped, {$account->failed_messages} failed.");
                $this->error("Last Error: " . $account->last_error);
                return Command::SUCCESS;
            } else {
                $this->error("FAILED: Mailbox {$account->email} failed migration.");
                $this->error("Error detail: " . $account->last_error);
                return Command::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error("Critical error during command run: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
