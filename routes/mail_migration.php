<?php

use App\Http\Controllers\MailMigrationController;
use App\Http\Controllers\MailMigrationImportController;
use Illuminate\Support\Facades\Route;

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
