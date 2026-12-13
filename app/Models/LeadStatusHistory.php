<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadStatusHistory extends Model
{
    use HasFactory;

    protected $connection = 'pgsql';

    protected $fillable = [
        'lead_id',
        'status',
        'note',
        'created_by_id'
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
       // return $this->belongsTo(User::class, 'created_by_id')->select('id', 'uuid', 'name', 'email', 'thumbnail_image_path');
    }
}
