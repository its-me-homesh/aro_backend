<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadUserHistory extends Model
{
    use HasFactory;
    protected $connection = 'pgsql';
    protected $fillable = [
        'description',
        'lead_id',
        'user_id',
        'created_by_id'
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
       // return $this->belongsTo(User::class, 'user_id')->select('id', 'uuid', 'name', 'email', 'thumbnail_image_path');
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
        //return $this->belongsTo(User::class, 'created_by_id')->select('id', 'uuid', 'name', 'email', 'thumbnail_image_path');
    }
}
