<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\SoftDeletes;
use anlutro\LaravelSettings\Facade as Setting;
use Illuminate\Support\Facades\Log;

class Developer extends Model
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
        'full_name',
        'main_developer',
        'website_url',
        'address',
        'address_line_1',
        'address_line_2',
        'contact_no',
        'contact_email',
        'status',
        'description',
        'display_order',
        'meta',
        'active',
        'country_id',
        'image_path',
        'thumbnail_image_path',
        'banner_image_path',
        'state_id',
        'po_box',
        'trn_number',
        'city_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id'

    ];
    protected $casts = [
        'meta' => 'array'
    ];
    protected $logBooleans = [
        'active',
    ];
    protected $logRelations = [
        'country_id' => ['relation' => 'country', 'column' => 'name'],
        'state_id' => ['relation' => 'state', 'column' => 'name'],
        'city_id' => ['relation' => 'city', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
    ];

    protected $logManyToManyRelations = [];

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Developer::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
            $model->slug = generateSlug($model->name, Developer::class);
        });
        static::updating(function ($model) {
            if ($model->updated_by_id === null) {
                $model->updated_by_id = auth()->id();
            }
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

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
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
}
