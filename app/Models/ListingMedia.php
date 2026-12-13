<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
class ListingMedia extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $connection = "pgsql";

    protected $fillable = [
        'listing_id',
        'media_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id'
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($user) {
            $user->created_by_id = auth()->id();
        });
        static::updating(function ($user) {
            $user->updated_by_id = auth()->id();
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
        });
    }
    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}

