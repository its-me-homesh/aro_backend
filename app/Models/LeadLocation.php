<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadLocation extends Model
{
    protected $connection = 'pgsql';
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'location_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by_id = auth()->id();
        });
        static::updating(function ($model) {
            $model->updated_by_id = auth()->id();
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
            $model->saveQuietly();
        });
    }
    
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
    public function location()
    {
        return $this->belongsTo(Location::class);
    }
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
