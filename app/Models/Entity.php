<?php

namespace App\Models;

use anlutro\LaravelSettings\Facade as Setting;
use App\Traits\LogsRelationships;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Entity extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $fillable = [
        'uuid',
        'name',
        'legal_name',
        'description',
        'slug',
        'licences_number',
        'status',
        'country_id',
        'state_id',
        'city_id',
        'email',
        'phone_number',
        'office_address',
        'start_date',
        'end_date',
        'website_link',
        'logo_path',
        'ref_number',
        'color_code',
        'banner_path',
        'display_order',
        'meta',
        'parent_id',
        'head_user_id',
        'active',
        'notification_emails_for_listings',
        'notification_emails_for_leads',
        'fetch_listings_through_xml',
        'fetch_listings_url',
        'watermark_url',
        'notifications'
    ];

    protected $casts = [
        'meta' => 'array',
        'banner_path' => 'array',
        'notification_emails_for_listings' => 'array',
        'notification_emails_for_leads' => 'array',
        'fetch_listings_through_xml' => 'boolean',
        'notifications' => 'array'
    ];
    protected $logBooleans = [
        'active'
    ];
    protected $logRelations = [
        'parent_id' => ['relation' => 'parent', 'column' => 'name'],
        'head_user_id' => ['relation' => 'entityHead', 'column' => 'name'],
    ];

    protected $logManyToManyRelations = [
        'users' => ['relation' => 'users', 'column' => 'name'],
    ];
    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Entity::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
            $model->slug = generateSlug($model->name, Entity::class);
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

    public function getIsProfileCompleteAttribute()
    {
        if ($this->ref_number && $this->name && $this->email && $this->phone_number && $this->status === 'Active') {
            return true;
        }
        return false;
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }
    public function users()
    {
        return $this->belongsToMany(User::class, 'entity_users');
    }
    public function country()
    {
        return $this->belongsTo(Country::class);
    }
    public function state()
    {
        return $this->belongsTo(State::class);
    }
    public function city()
    {
        return $this->belongsTo(City::class);
    }
    public function entityHead()
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function portals()
    {
        return $this->belongsToMany(Portal::class, 'entity_portals');
    }

    public function parent()
    {
        return $this->belongsTo(Entity::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Entity::class, 'parent_id');
    }
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'entity_media')
            ->orderBy('media.display_order');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'entity_documents')
            ->orderBy('entity_documents.display_order');
    }
    public function permissions()
    {
        return $this->hasMany(Permission::class);
    }
}
