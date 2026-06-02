<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MailMigrationBatch extends Model
{
    protected $fillable = [
        'batch_name',
        'old_host',
        'old_port',
        'old_ssl',
        'new_host',
        'new_port',
        'new_ssl',
        'status',
        'total_accounts',
        'completed_accounts',
        'failed_accounts',
        'total_messages',
        'migrated_messages',
        'failed_messages',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'old_ssl' => 'boolean',
        'new_ssl' => 'boolean',
        'total_accounts' => 'integer',
        'completed_accounts' => 'integer',
        'failed_accounts' => 'integer',
        'total_messages' => 'integer',
        'migrated_messages' => 'integer',
        'failed_messages' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(MailMigrationAccount::class, 'batch_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MailMigrationLog::class, 'batch_id');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(MailMigrationImport::class, 'batch_id');
    }
}
