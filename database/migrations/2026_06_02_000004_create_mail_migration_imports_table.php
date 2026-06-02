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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_migration_imports');
    }
};
