<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailMigrationLog extends Model
{
    protected $fillable = [
        'batch_id',
        'account_id',
        'folder',
        'source_uid',
        'message_id',
        'status',
        'error_message',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MailMigrationAccount::class, 'account_id');
    }
}
