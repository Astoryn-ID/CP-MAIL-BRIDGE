<?php

namespace App\Http\Controllers;

use App\Models\MailMigrationImport;
use App\Services\MailAccountExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MailMigrationImportController extends Controller
{
    protected MailAccountExcelImportService $importService;

    public function __construct(MailAccountExcelImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Show the upload form.
     */
    public function showImportForm()
    {
        return view('mail-migrations.import');
    }

    /**
     * Process upload, calculate match preview, and save import state.
     */
    public function preview(Request $request)
    {
        $request->validate([
            // Host Configurations
            'batch_name' => 'required|string|max:255',
            'old_host' => 'required|string',
            'old_port' => 'required|integer|min:1',
            'new_host' => 'required|string',
            'new_port' => 'required|integer|min:1',
            // File Uploads
            'source_file' => 'required|file|mimes:xlsx,xls,csv,txt',
            'target_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $sourceFile = $request->file('source_file');
        $targetFile = $request->file('target_file');

        try {
            // Parse Files
            $sourceRows = $this->importService->parseExcel($sourceFile);
            $targetRows = $this->importService->parseExcel($targetFile);

            if (empty($sourceRows)) {
                return redirect()->back()->withErrors(['Source file is empty or headers could not be matched.'])->withInput();
            }
            if (empty($targetRows)) {
                return redirect()->back()->withErrors(['Target file is empty or headers could not be matched.'])->withInput();
            }

            // Build Delta Preview
            $payload = $this->importService->buildPreviewPayload($sourceRows, $targetRows);

            // Store import state for preview confirmation
            $import = MailMigrationImport::create([
                'source_file_name' => $sourceFile->getClientOriginalName(),
                'target_file_name' => $targetFile->getClientOriginalName(),
                'total_source_rows' => count($sourceRows),
                'total_target_rows' => count($targetRows),
                'matched_count' => count($payload['matched']),
                'missing_target_count' => count($payload['missing_target']),
                'extra_target_count' => count($payload['extra_target']),
                'invalid_count' => count($payload['invalid']),
                'status' => 'preview',
                'preview_payload' => $payload,
            ]);

            $hostConfig = [
                'batch_name' => $request->input('batch_name'),
                'old_host' => $request->input('old_host'),
                'old_port' => $request->input('old_port'),
                'old_ssl' => $request->has('old_ssl'),
                'new_host' => $request->input('new_host'),
                'new_port' => $request->input('new_port'),
                'new_ssl' => $request->has('new_ssl'),
            ];

            return view('mail-migrations.preview', compact('import', 'payload', 'hostConfig'));

        } catch (\Exception $e) {
            Log::error("Excel import failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return redirect()->back()->withErrors(['Failed to parse Excel files: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Confirm matched records and convert to active migration batch.
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'import_id' => 'required|integer|exists:mail_migration_imports,id',
            'batch_name' => 'required|string|max:255',
            'old_host' => 'required|string',
            'old_port' => 'required|integer',
            'old_ssl' => 'required|boolean',
            'new_host' => 'required|string',
            'new_port' => 'required|integer',
            'new_ssl' => 'required|boolean',
        ]);

        $importId = $request->input('import_id');
        $batchData = [
            'batch_name' => $request->input('batch_name'),
            'old_host' => $request->input('old_host'),
            'old_port' => $request->input('old_port'),
            'old_ssl' => (bool)$request->input('old_ssl'),
            'new_host' => $request->input('new_host'),
            'new_port' => $request->input('new_port'),
            'new_ssl' => (bool)$request->input('new_ssl'),
        ];

        try {
            $batch = $this->importService->confirmImport($importId, $batchData);

            return redirect()->route('mail-migrations.show', $batch->id)
                ->with('success', "Excel import confirmed successfully. Created batch with " . $batch->total_accounts . " matched mailboxes.");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['Failed to confirm import: ' . $e->getMessage()]);
        }
    }

    /**
     * Download CSV listing of missing target email mailboxes.
     */
    public function downloadMissingTarget(MailMigrationImport $import)
    {
        $payload = $import->preview_payload;
        $missing = $payload['missing_target'] ?? [];

        if (empty($missing)) {
            return redirect()->back()->with('warning', 'No missing target mailboxes to export.');
        }

        return response()->streamDownload(function () use ($missing) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Source Password', 'Quota']);
            foreach ($missing as $row) {
                fputcsv($file, [
                    $row['email'] ?? '',
                    $row['source_password'] ?? '',
                    $row['quota'] ?? ''
                ]);
            }
            fclose($file);
        }, 'missing_targets_from_import_' . $import->id . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Download CSV listing of invalid rows from parsed files.
     */
    public function downloadInvalidRows(MailMigrationImport $import)
    {
        $payload = $import->preview_payload;
        $invalid = $payload['invalid'] ?? [];

        if (empty($invalid)) {
            return redirect()->back()->with('warning', 'No invalid rows to export.');
        }

        return response()->streamDownload(function () use ($invalid) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Raw Password', 'Quota', 'Error Reason']);
            foreach ($invalid as $row) {
                fputcsv($file, [
                    $row['email'] ?? '',
                    $row['password'] ?? '',
                    $row['quota'] ?? '',
                    $row['reason'] ?? ''
                ]);
            }
            fclose($file);
        }, 'invalid_rows_from_import_' . $import->id . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
