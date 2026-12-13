<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ListingViews extends Model
{
    use HasFactory;
    protected $connection = 'pgsql';
    protected $fillable = [
        'listing_id',
        'view_id',
    ];


    public function view()
    {
        return $this->belongsTo(View::class);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
