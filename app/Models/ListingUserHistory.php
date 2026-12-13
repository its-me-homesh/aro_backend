<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingUserHistory extends Model
{
    use HasFactory;
    protected $connection = 'pgsql';
    protected $fillable = [
        'description',
        'listing_id',
        'user_id',
        'marketed_by_id',
        'referred_by_id',
        'created_by_id'
    ];

    public function marketedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketed_by_id')->select('id', 'uuid', 'name', 'email');
    }
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_id')->select('id', 'uuid', 'name', 'email');
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->select('id', 'uuid', 'name', 'email',);
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id')->select('id', 'uuid', 'name', 'email');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }
}
