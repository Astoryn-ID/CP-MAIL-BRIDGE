<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MailMigrationAccount extends Model
{
    protected $fillable = [
        'batch_id',
        'email',
        'source_password',
        'target_password',
        'status',
        'total_messages',
        'migrated_messages',
        'failed_messages',
        'skipped_messages',
        'last_error',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'source_password' => 'encrypted',
        'target_password' => 'encrypted',
        'total_messages' => 'integer',
        'migrated_messages' => 'integer',
        'failed_messages' => 'integer',
        'skipped_messages' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MailMigrationLog::class, 'account_id');
    }
}
