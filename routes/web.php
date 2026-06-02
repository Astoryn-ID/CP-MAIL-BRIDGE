<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('mail-migrations.index');
});

require __DIR__.'/mail_migration.php';
