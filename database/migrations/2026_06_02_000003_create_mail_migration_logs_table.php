<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_migration_logs');
    }
};
