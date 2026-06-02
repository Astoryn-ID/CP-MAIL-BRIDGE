<?php

namespace App\Services;

use App\Models\MailMigrationAccount;
use App\Models\MailMigrationBatch;
use App\Models\MailMigrationImport;
use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class MailAccountExcelImportService
{
    /**
     * Parse Excel file and extract rows.
     */
    public function parseExcel($file): array
    {
        // Simple mock array import using Laravel Excel
        $data = Excel::toArray(new class {}, $file);
        $sheet = $data[0] ?? [];
        if (empty($sheet)) {
            return [];
        }

        $headerRow = array_shift($sheet);
        $map = $this->detectHeaderMap($headerRow);

        $emailIdx = $map['email_idx'] !== null ? $map['email_idx'] : 0;
        $passwordIdx = $map['password_idx'] !== null ? $map['password_idx'] : 1;
        $quotaIdx = $map['quota_idx'];

        $rows = [];
        foreach ($sheet as $row) {
            // Skip completely empty rows
            $hasData = false;
            foreach ($row as $cell) {
                if ($cell !== null && $cell !== '') {
                    $hasData = true;
                    break;
                }
            }
            if (!$hasData) {
                continue;
            }

            $email = isset($row[$emailIdx]) ? (string)$row[$emailIdx] : null;
            $password = isset($row[$passwordIdx]) ? (string)$row[$passwordIdx] : null;
            $quota = $quotaIdx !== null && isset($row[$quotaIdx]) ? (string)$row[$quotaIdx] : null;

            $rows[] = [
                'email' => $email,
                'password' => $password,
                'quota' => $quota,
            ];
        }

        return $rows;
    }

    /**
     * Detect header index mappings based on common aliases.
     */
    protected function detectHeaderMap(array $headers): array
    {
        $emailAliases = ['email', 'email address', 'account', 'username', 'user', 'alamat email'];
        $passwordAliases = ['password', 'pass', 'source_password', 'target_password', 'sandi', 'kata sandi'];
        $quotaAliases = ['quota', 'disk', 'storage', 'limit', 'kuota'];

        $map = [
            'email_idx' => null,
            'password_idx' => null,
            'quota_idx' => null,
        ];

        foreach ($headers as $idx => $header) {
            if ($header === null || $header === '') {
                continue;
            }
            $clean = strtolower(trim((string)$header));
            
            if ($map['email_idx'] === null && in_array($clean, $emailAliases, true)) {
                $map['email_idx'] = $idx;
            } elseif ($map['password_idx'] === null && in_array($clean, $passwordAliases, true)) {
                $map['password_idx'] = $idx;
            } elseif ($map['quota_idx'] === null && in_array($clean, $quotaAliases, true)) {
                $map['quota_idx'] = $idx;
            }
        }

        return $map;
    }

    /**
     * Normalize and validate rows, splitting into valid and invalid.
     */
    public function normalizeAndValidate(array $rows): array
    {
        $valid = [];
        $invalid = [];

        foreach ($rows as $row) {
            $email = isset($row['email']) ? trim($row['email']) : '';
            $password = isset($row['password']) ? trim($row['password']) : '';
            $quota = isset($row['quota']) ? trim($row['quota']) : null;

            if ($email === '' && $password === '') {
                continue; // Ignore completely blank row
            }

            $emailLower = strtolower($email);
            
            // Validate email format
            if (!filter_var($emailLower, FILTER_VALIDATE_EMAIL)) {
                $invalid[] = [
                    'email' => $email ?: '(Blank)',
                    'password' => $password,
                    'quota' => $quota,
                    'reason' => 'Invalid email format'
                ];
                continue;
            }

            if ($password === '') {
                $invalid[] = [
                    'email' => $emailLower,
                    'password' => $password,
                    'quota' => $quota,
                    'reason' => 'Password is required'
                ];
                continue;
            }

            $valid[] = [
                'email' => $emailLower,
                'password' => $password,
                'quota' => $quota,
            ];
        }

        return [
            'valid' => $valid,
            'invalid' => $invalid,
        ];
    }

    /**
     * Build import preview payload.
     */
    public function buildPreviewPayload(array $sourceRows, array $targetRows): array
    {
        $normalizedSource = $this->normalizeAndValidate($sourceRows);
        $normalizedTarget = $this->normalizeAndValidate($targetRows);

        $validSource = $normalizedSource['valid'];
        $invalidSource = $normalizedSource['invalid'];

        $validTarget = $normalizedTarget['valid'];
        $invalidTarget = $normalizedTarget['invalid'];

        $matched = [];
        $missingTarget = [];
        $extraTarget = [];

        // Build target lookup dictionary
        $targetMap = [];
        foreach ($validTarget as $row) {
            $targetMap[$row['email']] = $row;
        }

        $processedEmails = [];
        foreach ($validSource as $row) {
            $email = $row['email'];
            $processedEmails[$email] = true;

            if (isset($targetMap[$email])) {
                $matched[] = [
                    'email' => $email,
                    'source_password' => $row['password'],
                    'target_password' => $targetMap[$email]['password'],
                    'quota' => $row['quota'] ?? $targetMap[$email]['quota'] ?? null,
                ];
            } else {
                $missingTarget[] = [
                    'email' => $email,
                    'source_password' => $row['password'],
                    'quota' => $row['quota'],
                ];
            }
        }

        // Find extra target accounts (in target but not source)
        foreach ($validTarget as $row) {
            $email = $row['email'];
            if (!isset($processedEmails[$email])) {
                $extraTarget[] = [
                    'email' => $email,
                    'target_password' => $row['password'],
                    'quota' => $row['quota'],
                ];
            }
        }

        // Combine invalid rows
        $invalidRows = [];
        foreach ($invalidSource as $row) {
            $row['reason'] = 'Source file: ' . $row['reason'];
            $invalidRows[] = $row;
        }
        foreach ($invalidTarget as $row) {
            $row['reason'] = 'Target file: ' . $row['reason'];
            $invalidRows[] = $row;
        }

        return [
            'matched' => $matched,
            'missing_target' => $missingTarget,
            'extra_target' => $extraTarget,
            'invalid' => $invalidRows,
        ];
    }

    /**
     * Mask password for safe display in preview screen.
     */
    public function maskPassword(?string $password): string
    {
        if ($password === null || $password === '') {
            return '';
        }
        $len = strlen($password);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }
        return substr($password, 0, 2) . str_repeat('*', $len - 4) . substr($password, -2);
    }

    /**
     * Confirm matching accounts, create migration batch, and initialize account records.
     */
    public function confirmImport(int $importId, array $batchData): MailMigrationBatch
    {
        $import = MailMigrationImport::findOrFail($importId);
        $payload = $import->preview_payload;

        $batch = MailMigrationBatch::create([
            'batch_name' => $batchData['batch_name'],
            'old_host' => $batchData['old_host'],
            'old_port' => $batchData['old_port'],
            'old_ssl' => $batchData['old_ssl'],
            'new_host' => $batchData['new_host'],
            'new_port' => $batchData['new_port'],
            'new_ssl' => $batchData['new_ssl'],
            'status' => 'pending',
            'total_accounts' => count($payload['matched'] ?? []),
        ]);

        foreach ($payload['matched'] as $account) {
            MailMigrationAccount::create([
                'batch_id' => $batch->id,
                'email' => $account['email'],
                'source_password' => $account['source_password'], // Automatically cast to encrypted
                'target_password' => $account['target_password'], // Automatically cast to encrypted
                'status' => 'pending',
            ]);
        }

        $import->update([
            'batch_id' => $batch->id,
            'status' => 'confirmed',
        ]);

        return $batch;
    }
}
