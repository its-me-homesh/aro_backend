<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportLog extends Model
{
    protected $connection = 'logs';

    protected $fillable = [
        'entity_id',
        'url',
        'model',
        'total',
        'processed',
        'failed',
        'skipped',
        'created',
        'updated',
        'deleted',
        'description',
        'last_updated_at',
        'last_run_at',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ImportLogItem::class);
    }
}
