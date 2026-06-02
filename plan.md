# PRD & Development Plan — CPanel Mail Bridge

## 1. Product Overview

**Product Name:** CPanel Mail Bridge  
**Platform:** Laravel Web Application / Internal Tool  
**Purpose:** Membantu migrasi/copy mailbox email dari cPanel lama ke cPanel baru tanpa membutuhkan akses administrator cPanel/WHM.

Aplikasi ini melakukan migrasi email menggunakan protokol **IMAP**, bukan cPanel API. Fokus utama sistem adalah kasus migrasi hosting dengan domain email yang sama, misalnya dari `user@domain.com` di cPanel A ke `user@domain.com` di cPanel B.

Karena domain source dan target bisa sama, aplikasi tidak boleh bergantung pada `mail.domain.com` sebagai IMAP host. User harus mengisi **old host/IP** untuk server lama dan **new host/IP** untuk server baru.

---

## 2. Problem Statement

Saat berpindah hosting dari cPanel A ke cPanel B, email account sering kali memiliki domain dan alamat email yang sama. Masalahnya, setelah DNS/MX berpindah ke server baru, hostname seperti `mail.domain.com` akan mengarah ke server baru, sehingga email di server lama tidak bisa diambil jika aplikasi hanya menggunakan hostname domain.

Selain itu, tanpa akses admin cPanel/WHM, user tidak bisa mengambil/membuat akun email secara otomatis melalui cPanel API. Maka migrasi harus dilakukan dengan credential masing-masing mailbox.

---

## 3. Goals

1. Membuat aplikasi Laravel untuk migrasi email antar cPanel menggunakan IMAP.
2. Mendukung migrasi batch banyak akun email sekaligus.
3. Mendukung input akun manual via CSV textarea.
4. Mendukung import akun dari dua file Excel: cPanel A/source dan cPanel B/target.
5. Melakukan auto-matching email source dan target berdasarkan alamat email.
6. Menyalin folder dan email secara utuh, termasuk attachment.
7. Menyediakan logging, progress, retry, resume, dan duplicate prevention.
8. Menyediakan CLI command dan queue worker untuk migrasi jangka panjang.

---

## 4. Non-Goals

1. Tidak membuat akun email otomatis di cPanel.
2. Tidak menggunakan cPanel API/WHM API.
3. Tidak menghapus email dari server lama.
4. Tidak menjadi mail server.
5. Tidak menjadi email client penuh seperti webmail.
6. Tidak wajib multi-user login pada MVP.

---

## 5. Target Users

1. SysAdmin internal.
2. Web developer yang menangani migrasi hosting.
3. Tim support hosting.
4. Agency/developer yang sering memindahkan website dan email client dari hosting lama ke hosting baru.

---

## 6. Key Use Case

### Use Case Utama

User ingin memindahkan email dari hosting lama ke hosting baru dengan domain yang sama.

Contoh:

```txt
Old cPanel A: admin@domain.com
New cPanel B: admin@domain.com
Domain: sama
Server: beda
```

Aplikasi harus connect seperti ini:

```txt
Source IMAP Host: old_host / IP server lama
Target IMAP Host: new_host / IP server baru
Username Source: admin@domain.com
Username Target: admin@domain.com
```

Bukan seperti ini:

```txt
Source IMAP Host: mail.domain.com
Target IMAP Host: mail.domain.com
```

Karena `mail.domain.com` hanya bisa mengarah ke salah satu server berdasarkan DNS aktif.

---

## 7. Tech Stack

- Laravel 12/13
- Blade
- Bootstrap 5
- MySQL
- Laravel Queue
- Laravel Excel: `maatwebsite/excel`
- PHP IMAP extension atau IMAP library stabil
- Laravel encrypted cast untuk password
- Laravel Artisan Command

---

## 8. Core Modules

1. Migration Batch Management
2. Migration Account Management
3. Manual CSV Account Import
4. Excel Source-Target Matching Import
5. IMAP Connection Test
6. Batch Migration Worker
7. Migration Logs
8. Dashboard Progress
9. CLI Commands
10. Configuration & Troubleshooting

---

## 9. Functional Requirements

## 9.1 Migration Batch Management

### Description

Batch adalah satu paket migrasi yang berisi konfigurasi server lama, server baru, dan banyak akun email yang akan dimigrasikan.

### Fields

- `batch_name`
- `old_host`
- `old_port`, default `993`
- `old_ssl`, default `true`
- `new_host`
- `new_port`, default `993`
- `new_ssl`, default `true`
- `status`
- `total_accounts`
- `completed_accounts`
- `failed_accounts`
- `total_messages`
- `migrated_messages`
- `failed_messages`
- `started_at`
- `finished_at`

### Status

- `pending`
- `testing`
- `running`
- `completed`
- `failed`
- `partial`

---

## 9.2 Manual CSV Account Import

### Description

User dapat menambahkan banyak akun email menggunakan textarea CSV.

### CSV Format

```csv
email,source_password,target_password
admin@domain.com,oldpass123,newpass123
sales@domain.com,oldpass456,newpass456
```

### Rules

1. Email wajib valid.
2. Password source dan target wajib diisi.
3. Password harus disimpan terenkripsi.
4. Password tidak boleh tampil ulang di UI.
5. Invalid row harus ditolak atau ditampilkan sebagai error.

---

## 9.3 Excel Import & Auto Matching

### Description

User dapat upload dua file Excel:

1. Excel cPanel A / Source
2. Excel cPanel B / Target

Sistem membaca kedua file, melakukan normalisasi data, lalu mencocokkan akun berdasarkan email.

### Supported File Types

- `.xlsx`
- `.xls`
- `.csv`

### Flexible Header Mapping

#### Email Column Aliases

- `email`
- `Email`
- `EMAIL`
- `account`
- `Account`
- `username`
- `Username`
- `user`
- `User`

#### Password Column Aliases

- `password`
- `Password`
- `PASSWORD`
- `pass`
- `PASS`
- `source_password`
- `target_password`

#### Optional Columns

- `quota`
- `Quota`
- `disk`
- `storage`

### Normalization

1. Trim whitespace.
2. Lowercase email.
3. Validate email format.
4. Ignore empty rows.
5. Detect duplicate email rows if possible.

### Matching Results

System harus menghasilkan:

1. `matched_accounts`
2. `missing_target_accounts`
3. `extra_target_accounts`
4. `invalid_rows`

### Matched Account Rule

Jika email ada di source dan target:

```txt
email = matched email
source_password = password dari Excel source
target_password = password dari Excel target
```

### Missing Target Rule

Jika email ada di source tetapi tidak ada di target:

```txt
status = missing_target
```

Tidak boleh otomatis dibuatkan akun di cPanel baru karena aplikasi tidak memiliki akses admin/API.

### Extra Target Rule

Jika email ada di target tetapi tidak ada di source:

```txt
status = extra_target
```

Tidak perlu dimigrasikan.

### Preview Page

Preview harus menampilkan:

1. Matched accounts.
2. Missing target accounts.
3. Extra target accounts.
4. Invalid rows.
5. Password dalam bentuk masked.
6. Tombol `Confirm Import`.
7. Tombol `Cancel Import`.
8. Tombol `Download Missing Target`.
9. Tombol `Download Invalid Rows`.

### Confirm Import

Saat user menekan `Confirm Import`:

1. Buat batch jika belum ada.
2. Simpan matched accounts saja.
3. Enkripsi source password dan target password.
4. Update status import menjadi `confirmed`.
5. Jangan simpan missing target sebagai migration account.
6. Jangan simpan extra target sebagai migration account.
7. Hapus file Excel upload jika konfigurasi `keep_uploaded_excel = false`.

---

## 9.4 IMAP Connection Test

### Description

User bisa melakukan test connection untuk source dan target.

### Scope

1. Test per akun.
2. Test semua akun dalam batch.

### Test Source

```txt
host = old_host
port = old_port
ssl = old_ssl
username = email
password = source_password
```

### Test Target

```txt
host = new_host
port = new_port
ssl = new_ssl
username = email
password = target_password
```

### Result

- Success
- Failed
- Error message detail

---

## 9.5 IMAP Email Migration

### Description

Worker melakukan migrasi email dari source mailbox ke target mailbox.

### Flow

1. Load account dan batch.
2. Connect ke source IMAP.
3. Connect ke target IMAP.
4. Ambil semua folder dari source.
5. Mapping folder standard.
6. Buat folder di target jika belum ada.
7. Ambil semua UID email dari folder source.
8. Cek apakah UID/message sudah pernah sukses dimigrasikan.
9. Jika sudah sukses, skip.
10. Jika belum, ambil raw RFC822/MIME message.
11. Append raw message ke folder target.
12. Simpan log success/failed/skipped.
13. Update progress account.
14. Update progress batch.

### Important Rules

1. Copy raw RFC822/MIME message supaya attachment ikut terbawa.
2. Gunakan `FT_PEEK` atau equivalent agar email source tidak berubah status menjadi read.
3. Jangan hapus email source.
4. Kalau satu email gagal, lanjut email berikutnya.
5. Kalau satu folder gagal, lanjut folder berikutnya jika memungkinkan.
6. Kalau satu akun gagal, akun lain tetap bisa jalan.
7. Harus bisa resume.
8. Harus mencegah duplicate.

---

## 9.6 Folder Mapping

### Standard Folder Mapping

```txt
INBOX => INBOX
Sent Items => Sent
Sent => Sent
Draft => Drafts
Drafts => Drafts
Deleted Items => Trash
Trash => Trash
Junk => Spam
Spam => Spam
```

### Custom Folder

Folder custom harus dibuat dengan nama yang sama di target.

---

## 9.7 Duplicate Prevention

### Strategy

Gunakan kombinasi:

```txt
account_id + folder + source_uid
```

atau fallback:

```txt
account_id + folder + message_id
```

### Skip Rule

Jika log dengan kombinasi tersebut sudah berstatus `success`, maka email tersebut harus di-skip.

---

## 9.8 Migration Logs

### Description

Log harus disimpan per email/message.

### Fields

- `batch_id`
- `account_id`
- `folder`
- `source_uid`
- `message_id`
- `status`
- `error_message`
- `created_at`
- `updated_at`

### Status

- `success`
- `failed`
- `skipped`

---

## 9.9 Dashboard Progress

### Batch Dashboard

Tampilkan:

1. Total accounts.
2. Completed accounts.
3. Failed accounts.
4. Total messages.
5. Migrated messages.
6. Failed messages.
7. Progress bar.
8. Status badge.
9. Start batch button.
10. Test batch button.

### Account Detail

Tampilkan:

1. Email.
2. Status.
3. Total messages.
4. Migrated messages.
5. Failed messages.
6. Skipped messages.
7. Last error.
8. Start account button.
9. Test account button.
10. Logs table.

---

## 9.10 CLI Commands

### Command 1

```bash
php artisan mailbridge:migrate-batch {batchId}
```

Purpose:

- Menjalankan semua akun pending/failed/partial dalam satu batch.
- Bisa dispatch queue job atau run langsung sesuai opsi implementasi.

### Command 2

```bash
php artisan mailbridge:migrate-account {accountId}
```

Purpose:

- Menjalankan migrasi untuk satu akun email.

### Command 3

```bash
php artisan mailbridge:test-account {accountId}
```

Purpose:

- Test koneksi source dan target untuk satu akun.

---

## 10. Non-Functional Requirements

## 10.1 Security

1. Password harus encrypted cast.
2. Password tidak boleh tampil di UI.
3. Password tidak boleh masuk log.
4. File Excel upload dihapus setelah confirm secara default.
5. Error message tidak boleh membocorkan password.
6. Aplikasi internal tool, tapi tetap wajib aman.

## 10.2 Reliability

1. Worker harus support long-running migration.
2. Queue command harus bisa berjalan dengan `--timeout=0`.
3. Jika proses berhenti, migrasi dapat dilanjutkan.
4. Email yang sudah sukses tidak boleh dicopy ulang.
5. Per-message error tidak boleh menghentikan satu batch penuh.

## 10.3 Performance

1. Proses email dalam chunk.
2. Default chunk size: `100`.
3. Jangan load semua raw email sekaligus ke memory.
4. Batasi preview import default maksimum 5000 rows atau configurable.

## 10.4 Maintainability

1. Pisahkan logic ke services.
2. Controller tidak boleh terlalu gemuk.
3. Gunakan model relationship yang jelas.
4. Gunakan config file untuk opsi IMAP dan import.
5. Gunakan command untuk proses migrasi.

---

## 11. Database Schema

## 11.1 mail_migration_batches

```php
Schema::create('mail_migration_batches', function (Blueprint $table) {
    $table->id();
    $table->string('batch_name');
    $table->string('old_host');
    $table->unsignedInteger('old_port')->default(993);
    $table->boolean('old_ssl')->default(true);
    $table->string('new_host');
    $table->unsignedInteger('new_port')->default(993);
    $table->boolean('new_ssl')->default(true);
    $table->string('status')->default('pending');
    $table->unsignedInteger('total_accounts')->default(0);
    $table->unsignedInteger('completed_accounts')->default(0);
    $table->unsignedInteger('failed_accounts')->default(0);
    $table->unsignedBigInteger('total_messages')->default(0);
    $table->unsignedBigInteger('migrated_messages')->default(0);
    $table->unsignedBigInteger('failed_messages')->default(0);
    $table->timestamp('started_at')->nullable();
    $table->timestamp('finished_at')->nullable();
    $table->timestamps();
});
```

## 11.2 mail_migration_accounts

```php
Schema::create('mail_migration_accounts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('batch_id')->constrained('mail_migration_batches')->cascadeOnDelete();
    $table->string('email');
    $table->text('source_password');
    $table->text('target_password');
    $table->string('status')->default('pending');
    $table->unsignedBigInteger('total_messages')->default(0);
    $table->unsignedBigInteger('migrated_messages')->default(0);
    $table->unsignedBigInteger('failed_messages')->default(0);
    $table->unsignedBigInteger('skipped_messages')->default(0);
    $table->text('last_error')->nullable();
    $table->timestamp('started_at')->nullable();
    $table->timestamp('finished_at')->nullable();
    $table->timestamps();

    $table->index(['batch_id', 'email']);
});
```

## 11.3 mail_migration_logs

```php
Schema::create('mail_migration_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('batch_id')->constrained('mail_migration_batches')->cascadeOnDelete();
    $table->foreignId('account_id')->constrained('mail_migration_accounts')->cascadeOnDelete();
    $table->string('folder')->nullable();
    $table->string('source_uid')->nullable();
    $table->string('message_id')->nullable();
    $table->string('status');
    $table->text('error_message')->nullable();
    $table->timestamps();

    $table->index(['account_id', 'folder', 'source_uid']);
    $table->index(['account_id', 'folder', 'message_id']);
});
```

## 11.4 mail_migration_imports

```php
Schema::create('mail_migration_imports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('batch_id')->nullable()->constrained('mail_migration_batches')->nullOnDelete();
    $table->string('source_file_name')->nullable();
    $table->string('target_file_name')->nullable();
    $table->unsignedInteger('total_source_rows')->default(0);
    $table->unsignedInteger('total_target_rows')->default(0);
    $table->unsignedInteger('matched_count')->default(0);
    $table->unsignedInteger('missing_target_count')->default(0);
    $table->unsignedInteger('extra_target_count')->default(0);
    $table->unsignedInteger('invalid_count')->default(0);
    $table->string('status')->default('preview');
    $table->json('preview_payload')->nullable();
    $table->timestamps();
});
```

---

## 12. Models

## 12.1 MailMigrationBatch

Relations:

```php
public function accounts()
{
    return $this->hasMany(MailMigrationAccount::class, 'batch_id');
}

public function logs()
{
    return $this->hasMany(MailMigrationLog::class, 'batch_id');
}

public function imports()
{
    return $this->hasMany(MailMigrationImport::class, 'batch_id');
}
```

## 12.2 MailMigrationAccount

Relations:

```php
public function batch()
{
    return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
}

public function logs()
{
    return $this->hasMany(MailMigrationLog::class, 'account_id');
}
```

Casts:

```php
protected $casts = [
    'source_password' => 'encrypted',
    'target_password' => 'encrypted',
    'started_at' => 'datetime',
    'finished_at' => 'datetime',
];
```

## 12.3 MailMigrationLog

Relations:

```php
public function batch()
{
    return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
}

public function account()
{
    return $this->belongsTo(MailMigrationAccount::class, 'account_id');
}
```

## 12.4 MailMigrationImport

Relations:

```php
public function batch()
{
    return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
}
```

Casts:

```php
protected $casts = [
    'preview_payload' => 'array',
];
```

---

## 13. Services

## 13.1 ImapMailClient

Responsibilities:

- Membuka koneksi IMAP.
- Membaca folder.
- Membuat folder target.
- Membaca UID email.
- Membaca raw email.
- Append raw email ke target.
- Menutup koneksi.

Methods:

```php
connect(string $host, int $port, bool $ssl, string $email, string $password, string $folder = 'INBOX')
reconnect(string $folder)
listFolders(): array
folderExists(string $folder): bool
createFolder(string $folder): bool
getMessageUids(string $folder): array
getMessageIdByUid(string $uid): ?string
getRawMessageByUid(string $uid): string
appendRawMessage(string $folder, string $rawMessage): bool
close(): void
```

---

## 13.2 MailMigrationService

Responsibilities:

- Mengatur proses migrasi account.
- Mengatur proses migrasi folder.
- Menentukan skip/duplicate.
- Menulis log.
- Update progress.

Methods:

```php
migrateAccount(MailMigrationAccount $account): void
migrateFolder(MailMigrationAccount $account, string $folder): void
shouldSkip(MailMigrationAccount $account, string $folder, string $uid, ?string $messageId): bool
writeLog(MailMigrationAccount $account, string $folder, ?string $uid, ?string $messageId, string $status, ?string $errorMessage = null): void
updateAccountProgress(MailMigrationAccount $account): void
updateBatchProgress(MailMigrationBatch $batch): void
```

---

## 13.3 MailAccountExcelImportService

Responsibilities:

- Parse source Excel.
- Parse target Excel.
- Detect header.
- Normalize rows.
- Validate rows.
- Match source-target accounts.
- Generate preview payload.
- Confirm import.

Methods:

```php
parseSourceExcel($file): array
parseTargetExcel($file): array
normalizeRows(array $rows): array
detectHeaderMap(array $headers): array
validateRows(array $rows): array
matchAccounts(array $sourceRows, array $targetRows): array
maskPassword(?string $password): string
buildPreviewPayload(array $sourceRows, array $targetRows): array
confirmImport(int $importId): MailMigrationBatch
```

---

## 14. Routes

```php
Route::prefix('mail-migrations')->name('mail-migrations.')->group(function () {
    Route::get('/', [MailMigrationController::class, 'index'])->name('index');
    Route::get('/create', [MailMigrationController::class, 'create'])->name('create');
    Route::post('/', [MailMigrationController::class, 'store'])->name('store');
    Route::get('/{batch}', [MailMigrationController::class, 'show'])->name('show');
    Route::post('/{batch}/start', [MailMigrationController::class, 'start'])->name('start');
    Route::post('/{batch}/test', [MailMigrationController::class, 'test'])->name('test');

    Route::get('/accounts/{account}', [MailMigrationController::class, 'showAccount'])->name('accounts.show');
    Route::post('/accounts/{account}/start', [MailMigrationController::class, 'startAccount'])->name('accounts.start');
    Route::post('/accounts/{account}/test', [MailMigrationController::class, 'testAccount'])->name('accounts.test');

    Route::get('/import/form', [MailMigrationImportController::class, 'showImportForm'])->name('import.form');
    Route::post('/import/preview', [MailMigrationImportController::class, 'preview'])->name('import.preview');
    Route::post('/import/confirm', [MailMigrationImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/import/{import}/download-missing-target', [MailMigrationImportController::class, 'downloadMissingTarget'])->name('import.download-missing-target');
    Route::get('/import/{import}/download-invalid-rows', [MailMigrationImportController::class, 'downloadInvalidRows'])->name('import.download-invalid-rows');
});
```

---

## 15. Controllers

## 15.1 MailMigrationController

Methods:

```php
index()
create()
store()
show(MailMigrationBatch $batch)
start(MailMigrationBatch $batch)
test(MailMigrationBatch $batch)
showAccount(MailMigrationAccount $account)
startAccount(MailMigrationAccount $account)
testAccount(MailMigrationAccount $account)
```

## 15.2 MailMigrationImportController

Methods:

```php
showImportForm()
preview(Request $request)
confirm(Request $request)
downloadMissingTarget(MailMigrationImport $import)
downloadInvalidRows(MailMigrationImport $import)
```

---

## 16. Jobs

## 16.1 MigrateMailAccountJob

Responsibilities:

1. Accept account ID.
2. Load account with batch.
3. Run `MailMigrationService::migrateAccount()`.
4. Update status.
5. Handle error safely.
6. Do not fail entire batch if one email fails.

Suggested properties:

```php
public $timeout = 0;
public $tries = 1;
```

---

## 17. Artisan Commands

## 17.1 Migrate Batch

```bash
php artisan mailbridge:migrate-batch {batchId}
```

Options:

- Dispatch jobs for all pending/failed/partial accounts.
- Or run sync depending implementation.

## 17.2 Migrate Account

```bash
php artisan mailbridge:migrate-account {accountId}
```

## 17.3 Test Account

```bash
php artisan mailbridge:test-account {accountId}
```

---

## 18. Config

Create:

```txt
config/mailbridge.php
```

Content:

```php
return [
    'default_port' => 993,
    'default_ssl' => true,
    'imap_flags_ssl' => '/imap/ssl/novalidate-cert',
    'imap_flags_non_ssl' => '/imap/notls',
    'keep_uploaded_excel' => false,
    'chunk_size' => 100,
    'max_preview_rows' => 5000,
];
```

---

## 19. UI Pages

## 19.1 Batch Index

Path:

```txt
/mail-migrations
```

Content:

- Batch table.
- Batch name.
- Old host.
- New host.
- Status badge.
- Total accounts.
- Progress bar.
- Action buttons.

---

## 19.2 Create Batch

Path:

```txt
/mail-migrations/create
```

Content:

- Batch name.
- Old host.
- Old port.
- Old SSL.
- New host.
- New port.
- New SSL.
- CSV textarea.
- Submit button.
- Link to Excel import mode.

---

## 19.3 Excel Import Page

Path:

```txt
/mail-migrations/import/form
```

Content:

- Batch name.
- Old host.
- Old port.
- Old SSL.
- New host.
- New port.
- New SSL.
- Source Excel upload.
- Target Excel upload.
- Preview button.

---

## 19.4 Excel Preview Page

Content:

- Matched account table.
- Missing target table.
- Extra target table.
- Invalid rows table.
- Masked password.
- Confirm import button.
- Cancel import button.
- Download missing target button.
- Download invalid rows button.

---

## 19.5 Batch Detail

Content:

- Summary cards.
- Total accounts.
- Completed accounts.
- Failed accounts.
- Total messages.
- Migrated messages.
- Failed messages.
- Progress bar.
- Account table.
- Start batch button.
- Test batch button.

---

## 19.6 Account Detail

Content:

- Email.
- Status.
- Total messages.
- Migrated messages.
- Failed messages.
- Skipped messages.
- Last error.
- Start account button.
- Test account button.
- Logs table.

---

## 20. Status Badge Design

Use Bootstrap badge classes.

Suggested mapping:

```txt
pending => secondary
testing => info
running => primary
completed => success
failed => danger
partial => warning
success => success
skipped => secondary
```

---

## 21. Error Handling

1. Source IMAP failed:
   - account status = failed
   - save last_error

2. Target IMAP failed:
   - account status = failed
   - save last_error

3. Folder failed:
   - write log/error
   - continue next folder if possible

4. Message failed:
   - write failed log
   - increment failed_messages
   - continue next message

5. Batch partial:
   - if some accounts completed and some failed, batch status = partial

6. Worker stopped:
   - next run should resume using success logs

---

## 22. Development Plan

## Phase 1 — Foundation

1. Create Laravel module structure.
2. Create migrations.
3. Create models and relationships.
4. Create config `mailbridge.php`.
5. Create route file.
6. Create base layout/view structure.

### Deliverable

- Tables ready.
- Models ready.
- Config ready.
- Route loaded.

---

## Phase 2 — Manual Batch CRUD

1. Build batch index page.
2. Build create batch form.
3. Implement CSV textarea parser.
4. Validate CSV rows.
5. Save batch and accounts.
6. Encrypt passwords.
7. Build batch detail page.
8. Build account detail page.

### Deliverable

- User can create migration batch manually.
- User can see batch and account detail.

---

## Phase 3 — Excel Import Matching

1. Install and configure `maatwebsite/excel`.
2. Build Excel import form.
3. Implement source Excel parser.
4. Implement target Excel parser.
5. Implement flexible header detection.
6. Implement email normalization.
7. Implement source-target matching.
8. Build preview page.
9. Implement confirm import.
10. Implement download missing target.
11. Implement download invalid rows.
12. Delete uploaded Excel after confirm if configured.

### Deliverable

- User can upload Excel source and target.
- System can preview matched/missing/extra/invalid.
- User can confirm matched accounts into batch.

---

## Phase 4 — IMAP Client Service

1. Create `ImapMailClient`.
2. Implement connect/reconnect.
3. Implement list folders.
4. Implement folder exists.
5. Implement create folder.
6. Implement get message UIDs.
7. Implement get Message-ID.
8. Implement get raw message.
9. Implement append raw message.
10. Implement close connection.
11. Add SSL novalidate-cert support.

### Deliverable

- Service can connect and interact with IMAP source/target.

---

## Phase 5 — Connection Test

1. Implement account source test.
2. Implement account target test.
3. Implement batch test.
4. Show result in UI.
5. Store last error if failed.

### Deliverable

- User can test IMAP account before migration.

---

## Phase 6 — Migration Worker

1. Create `MailMigrationService`.
2. Implement `migrateAccount()`.
3. Implement `migrateFolder()`.
4. Implement folder mapping.
5. Implement duplicate prevention.
6. Implement log writing.
7. Implement progress update.
8. Implement per-message error handling.
9. Implement account/batch status update.

### Deliverable

- One account can be migrated safely.

---

## Phase 7 — Queue Job & CLI Commands

1. Create `MigrateMailAccountJob`.
2. Set long timeout.
3. Create `mailbridge:migrate-batch` command.
4. Create `mailbridge:migrate-account` command.
5. Create `mailbridge:test-account` command.
6. Add start batch button dispatching jobs.
7. Add start account button dispatching single job.

### Deliverable

- Batch migration can run from UI/queue.
- Batch migration can run from CLI.

---

## Phase 8 — Dashboard & UX Polish

1. Add status badge component.
2. Add progress bars.
3. Add summary cards.
4. Add pagination for logs.
5. Add filter by status.
6. Add refresh button.
7. Improve error visibility.
8. Improve empty state.

### Deliverable

- UI is usable for real migration operation.

---

## Phase 9 — Testing & Hardening

1. Test same domain migration using old IP and new IP.
2. Test invalid credentials.
3. Test SSL certificate mismatch.
4. Test large mailbox.
5. Test folder mapping.
6. Test resume after worker stopped.
7. Test duplicate prevention.
8. Test Excel import with missing target.
9. Test Excel import with extra target.
10. Test invalid rows.

### Deliverable

- MVP stable enough for internal usage.

---

## 23. Acceptance Criteria

## 23.1 Batch Creation

- User can create batch manually with CSV.
- User can create batch via Excel matching.
- Password is encrypted in database.
- Invalid email rows are rejected or reported.

## 23.2 Excel Import

- User can upload source and target Excel.
- System detects email/password columns with flexible headers.
- System normalizes email.
- System matches email correctly.
- Preview displays matched/missing/extra/invalid.
- Password is masked.
- Confirm import saves matched accounts only.
- Missing target can be downloaded.
- Invalid rows can be downloaded.

## 23.3 IMAP Test

- User can test source connection.
- User can test target connection.
- Error is displayed clearly if failed.

## 23.4 Migration

- System copies folders from source to target.
- System creates missing target folders.
- System copies raw messages with attachments.
- System skips already migrated messages.
- System logs success/failed/skipped.
- System can resume after interrupted migration.
- One failed message does not stop the whole account.
- One failed account does not stop the whole batch.

## 23.5 Dashboard

- Batch progress is visible.
- Account progress is visible.
- Error logs are visible.
- Status badges are clear.

---

## 24. Risks & Mitigation

## 24.1 IMAP Extension Missing

Risk:

- Server tidak memiliki PHP IMAP extension.

Mitigation:

- Dokumentasikan cara enable extension.
- Alternatif gunakan IMAP library stabil.

## 24.2 SSL Certificate Error

Risk:

- Jika connect menggunakan IP, SSL certificate mismatch.

Mitigation:

- Gunakan `/imap/ssl/novalidate-cert` configurable.

## 24.3 DNS Already Moved

Risk:

- `mail.domain.com` sudah mengarah ke server baru.

Mitigation:

- Wajib pakai old_host/IP dan new_host/IP.
- Jelaskan di README dan UI helper text.

## 24.4 Duplicate Email

Risk:

- Migration dijalankan berkali-kali dan email menjadi dobel.

Mitigation:

- Skip berdasarkan success log UID/message_id.

## 24.5 Large Mailbox Timeout

Risk:

- Mailbox besar menyebabkan proses lama.

Mitigation:

- Gunakan queue worker dan CLI.
- Set timeout 0.
- Proses chunk.

## 24.6 Missing Target Account

Risk:

- Email ada di source tapi belum dibuat di cPanel baru.

Mitigation:

- Excel import menampilkan missing target.
- User bisa download list missing target untuk dibuat manual.

---

## 25. README Requirements

README harus menjelaskan:

1. Tujuan aplikasi.
2. Cara kerja IMAP migration.
3. Catatan penting domain sama.
4. Kenapa tidak pakai `mail.domain.com`.
5. Cara install.
6. Cara enable PHP IMAP.
7. Cara install Laravel Excel.
8. Cara migrate database.
9. Cara include route.
10. Cara create batch manual CSV.
11. Cara import Excel source-target.
12. Cara start queue.
13. Cara run CLI.
14. Troubleshooting.

---

## 26. Installation Notes

```bash
composer require maatwebsite/excel
php artisan migrate
php artisan queue:work --timeout=0
```

Include route file in `routes/web.php`:

```php
require __DIR__.'/mail_migration.php';
```

Run batch migration:

```bash
php artisan mailbridge:migrate-batch 1
```

Run account migration:

```bash
php artisan mailbridge:migrate-account 1
```

Test account:

```bash
php artisan mailbridge:test-account 1
```

---

## 27. Final MVP Scope

MVP dianggap selesai jika aplikasi sudah bisa:

1. Create batch manual CSV.
2. Create batch dari Excel matching.
3. Test IMAP source/target.
4. Migrate satu akun email.
5. Migrate banyak akun via batch.
6. Copy folder dan raw email.
7. Preserve attachment.
8. Resume migration.
9. Skip duplicate.
10. Show logs and progress.
11. Export missing target dari Excel import.
12. Export invalid rows dari Excel import.

---

## 28. Future Enhancements

1. Login/authentication.
2. Role-based access control.
3. Real-time progress via broadcasting/websocket.
4. Auto-refresh dashboard.
5. Email notification after migration completed.
6. Advanced folder mapping UI.
7. Per-folder migration selection.
8. Dry-run mode.
9. Report export PDF/Excel.
10. Optional cPanel API integration if admin access is available.

