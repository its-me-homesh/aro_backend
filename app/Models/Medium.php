<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;


class Medium extends Model
{
    protected $connection = 'pgsql';
    protected $table = 'mediums';
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'description',
        'color_code',
        'icon',
        'badge',
        'model',
        'thumbnail_image_path',
        'image_path',
        'banner_image_path',
        'display_order',
        'meta',
        'active',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
    
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
            $model->slug = generateSlug($model->name, Medium::class);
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
}
