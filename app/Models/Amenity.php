<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\SoftDeletes;
use anlutro\LaravelSettings\Facade as Setting;
use Illuminate\Support\Facades\Log;

class Amenity extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';
    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'description',
        'color_code',
        'icon',
        'badge',
        'thumbnail_image_path',
        'image_path',
        'banner_image_path',
        'display_order',
        'meta',
        'active',
        'type_id'
    ];

    protected $casts = [
        'meta' => 'array',
    ];
    protected $logBooleans = [
        'active',
    ];
    protected $logRelations = [];
    protected $logManyToManyRelations = [];

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Amenity::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
            $model->slug = generateSlug($model->name, Amenity::class);
        });
        static::updating(function ($model) {
            $model->updated_by_id = auth()->id();
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
            $model->saveQuietly();
        });
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['updated_by_id']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }
    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id');
    }
}
