<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ListingDocument extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $connection = "pgsql";

    protected $fillable = [
        'listing_id',
        'document_id',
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

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
