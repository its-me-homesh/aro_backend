<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use anlutro\LaravelSettings\Facade as Setting;
use Illuminate\Support\Facades\Log;

class ListingAmenity extends Model
{
    use HasFactory;

    protected $connection = "pgsql";

    protected $fillable = [
        'listing_id',
        'amenity_id',
    ];

    public function amenity()
    {
        return $this->belongsTo(Amenity::class);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
