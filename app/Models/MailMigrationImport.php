<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailMigrationImport extends Model
{
    protected $fillable = [
        'batch_id',
        'source_file_name',
        'target_file_name',
        'total_source_rows',
        'total_target_rows',
        'matched_count',
        'missing_target_count',
        'extra_target_count',
        'invalid_count',
        'status',
        'preview_payload',
    ];

    protected $casts = [
        'preview_payload' => 'array',
        'total_source_rows' => 'integer',
        'total_target_rows' => 'integer',
        'matched_count' => 'integer',
        'missing_target_count' => 'integer',
        'extra_target_count' => 'integer',
        'invalid_count' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MailMigrationBatch::class, 'batch_id');
    }
}
