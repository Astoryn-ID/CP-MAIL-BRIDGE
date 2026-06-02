<?php

namespace App\Http\Controllers;

use App\Jobs\MigrateMailAccountJob;
use App\Models\MailMigrationAccount;
use App\Models\MailMigrationBatch;
use App\Models\MailMigrationLog;
use App\Services\ImapMailClient;
use App\Services\MailMigrationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MailMigrationController extends Controller
{
    protected MailMigrationService $migrationService;

    public function __construct(MailMigrationService $migrationService)
    {
        $this->migrationService = $migrationService;
    }

    /**
     * Display a listing of migration batches.
     */
    public function index()
    {
        $batches = MailMigrationBatch::withCount('accounts')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('mail-migrations.index', compact('batches'));
    }

    /**
     * Show the form for creating a new batch.
     */
    public function create()
    {
        return view('mail-migrations.create');
    }

    /**
     * Store a newly created batch (CSV import).
     */
    public function store(Request $request)
    {
        $request->validate([
            'batch_name' => 'required|string|max:255',
            'old_host' => 'required|string',
            'old_port' => 'required|integer|min:1',
            'new_host' => 'required|string',
            'new_port' => 'required|integer|min:1',
            'csv_data' => 'required|string',
        ]);

        $csvContent = $request->input('csv_data');
        $lines = preg_split('/\r\n|\r|\n/', $csvContent);
        
        $accountsData = [];
        $errors = [];
        
        foreach ($lines as $lineIndex => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Skip CSV header if present
            if ($lineIndex === 0 && preg_match('/^(email|username|account),/i', $line)) {
                continue;
            }

            $parts = str_getcsv($line);
            if (count($parts) < 3) {
                $errors[] = "Line " . ($lineIndex + 1) . ": Invalid row format. Must contain email, source_password, target_password.";
                continue;
            }

            $email = trim($parts[0]);
            $sourcePass = $parts[1];
            $targetPass = $parts[2];

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Line " . ($lineIndex + 1) . ": Invalid email address format ($email).";
                continue;
            }

            if (empty($sourcePass) || empty($targetPass)) {
                $errors[] = "Line " . ($lineIndex + 1) . ": Passwords cannot be empty.";
                continue;
            }

            $accountsData[] = [
                'email' => strtolower($email),
                'source_password' => $sourcePass,
                'target_password' => $targetPass,
            ];
        }

        if (!empty($errors)) {
            return redirect()->back()
                ->withErrors($errors)
                ->withInput();
        }

        if (empty($accountsData)) {
            return redirect()->back()
                ->withErrors(['No valid account records found in CSV textarea.'])
                ->withInput();
        }

        // Create Batch
        $batch = MailMigrationBatch::create([
            'batch_name' => $request->input('batch_name'),
            'old_host' => $request->input('old_host'),
            'old_port' => $request->input('old_port'),
            'old_ssl' => $request->has('old_ssl'),
            'new_host' => $request->input('new_host'),
            'new_port' => $request->input('new_port'),
            'new_ssl' => $request->has('new_ssl'),
            'status' => 'pending',
            'total_accounts' => count($accountsData),
        ]);

        // Create Accounts
        foreach ($accountsData as $account) {
            MailMigrationAccount::create([
                'batch_id' => $batch->id,
                'email' => $account['email'],
                'source_password' => $account['source_password'], // casts as encrypted
                'target_password' => $account['target_password'], // casts as encrypted
                'status' => 'pending',
            ]);
        }

        return redirect()->route('mail-migrations.show', $batch->id)
            ->with('success', 'Migration batch created successfully with ' . count($accountsData) . ' accounts.');
    }

    /**
     * Display batch progress dashboard.
     */
    public function show(MailMigrationBatch $batch)
    {
        $accounts = $batch->accounts()->paginate(25);
        return view('mail-migrations.show', compact('batch', 'accounts'));
    }

    /**
     * Start migration for a batch (dispatch jobs).
     */
    public function start(MailMigrationBatch $batch)
    {
        $accounts = $batch->accounts()
            ->whereIn('status', ['pending', 'failed', 'partial'])
            ->get();

        if ($accounts->isEmpty()) {
            return redirect()->back()->with('warning', 'No pending, failed, or partial accounts to migrate in this batch.');
        }

        $batch->update([
            'status' => 'running',
            'started_at' => $batch->started_at ?? now(),
        ]);

        foreach ($accounts as $account) {
            $account->update(['status' => 'pending']); // Reset status if failed/partial
            MigrateMailAccountJob::dispatch($account->id);
        }

        return redirect()->route('mail-migrations.show', $batch->id)
            ->with('success', 'Migration started in background for ' . $accounts->count() . ' accounts.');
    }

    /**
     * Test connection for all accounts in the batch.
     */
    public function test(MailMigrationBatch $batch)
    {
        $accounts = $batch->accounts;
        if ($accounts->isEmpty()) {
            return redirect()->back()->with('warning', 'No accounts in this batch to test.');
        }

        $batch->update(['status' => 'testing']);

        $successCount = 0;
        $failedCount = 0;

        foreach ($accounts as $account) {
            $sourceSuccess = false;
            $targetSuccess = false;
            $errorDetail = [];

            // Test Source Connection
            try {
                $client = new ImapMailClient();
                $client->connect(
                    $batch->old_host,
                    $batch->old_port,
                    $batch->old_ssl,
                    $account->email,
                    $account->source_password,
                    '' // half open connection only
                );
                $sourceSuccess = true;
                $client->close();
            } catch (Exception $e) {
                $errorDetail[] = "Source failed: " . $e->getMessage();
            }

            // Test Target Connection
            try {
                $client = new ImapMailClient();
                $client->connect(
                    $batch->new_host,
                    $batch->new_port,
                    $batch->new_ssl,
                    $account->email,
                    $account->target_password,
                    '' // half open
                );
                $targetSuccess = true;
                $client->close();
            } catch (Exception $e) {
                $errorDetail[] = "Target failed: " . $e->getMessage();
            }

            if ($sourceSuccess && $targetSuccess) {
                $account->update([
                    'status' => 'pending', // Reset status back to pending if tested successfully
                    'last_error' => null
                ]);
                $successCount++;
            } else {
                $account->update([
                    'status' => 'failed',
                    'last_error' => implode('; ', $errorDetail)
                ]);
                $failedCount++;
            }
        }

        // Reset batch status
        $this->migrationService->updateBatchProgress($batch);

        return redirect()->route('mail-migrations.show', $batch->id)
            ->with('success', "Test connection completed. Success: $successCount, Failed: $failedCount.");
    }

    /**
     * Show detail statistics and logs for a single mailbox.
     */
    public function showAccount(MailMigrationAccount $account)
    {
        $batch = $account->batch;
        
        // Filter by status if query parameter exists
        $statusFilter = request()->query('status');
        $query = $account->logs();
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(50);
        
        return view('mail-migrations.show-account', compact('account', 'batch', 'logs', 'statusFilter'));
    }

    /**
     * Start migration for a single account.
     */
    public function startAccount(MailMigrationAccount $account)
    {
        if (in_array($account->status, ['running'])) {
            return redirect()->back()->with('warning', 'This account is already running migration.');
        }

        $account->update(['status' => 'pending']);
        
        // Ensure batch is running
        $batch = $account->batch;
        if ($batch->status !== 'running') {
            $batch->update([
                'status' => 'running',
                'started_at' => $batch->started_at ?? now()
            ]);
        }

        MigrateMailAccountJob::dispatch($account->id);

        return redirect()->route('mail-migrations.accounts.show', $account->id)
            ->with('success', 'Migration job dispatched in background for this account.');
    }

    /**
     * Test connection for a single account.
     */
    public function testAccount(MailMigrationAccount $account)
    {
        $batch = $account->batch;
        $sourceSuccess = false;
        $targetSuccess = false;
        $errorDetail = [];

        // Test Source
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
            $sourceSuccess = true;
            $client->close();
        } catch (Exception $e) {
            $errorDetail[] = "Source failed: " . $e->getMessage();
        }

        // Test Target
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
            $targetSuccess = true;
            $client->close();
        } catch (Exception $e) {
            $errorDetail[] = "Target failed: " . $e->getMessage();
        }

        if ($sourceSuccess && $targetSuccess) {
            $account->update([
                'status' => 'pending',
                'last_error' => null
            ]);
            $this->migrationService->updateBatchProgress($batch);
            return redirect()->route('mail-migrations.accounts.show', $account->id)
                ->with('success', 'IMAP connection successful for both source and target servers.');
        } else {
            $err = implode('; ', $errorDetail);
            $account->update([
                'status' => 'failed',
                'last_error' => $err
            ]);
            $this->migrationService->updateBatchProgress($batch);
            return redirect()->route('mail-migrations.accounts.show', $account->id)
                ->with('error', 'IMAP connection failed: ' . $err);
        }
    }
}
