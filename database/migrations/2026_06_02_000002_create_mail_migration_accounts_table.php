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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_migration_accounts');
    }
};
