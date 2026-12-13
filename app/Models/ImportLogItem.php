<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportLogItem extends Model
{
    protected $connection = 'logs';

    protected $fillable = [
        'import_log_id',
        'data',
        'type',
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
