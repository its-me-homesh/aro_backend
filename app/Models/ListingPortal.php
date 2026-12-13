<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ListingPortal extends Model
{
    use HasFactory;
    protected $connection = 'pgsql';
    protected $fillable = [
        'listing_id',
        'portal_id',
    ];


    public function portal()
    {
        return $this->belongsTo(Portal::class);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
