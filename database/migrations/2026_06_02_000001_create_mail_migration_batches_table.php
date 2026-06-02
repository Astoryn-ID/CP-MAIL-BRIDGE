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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_migration_batches');
    }
};
