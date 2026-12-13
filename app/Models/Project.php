<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Project extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $fillable = [
        'uuid',
        'entity_id',
        'developer_id',
        'name',
        'permit_number',
        'permit_issue_date',
        'permit_expiry_date',
        'permit_qr_image',
        'permit_validity',
        'full_name',
        'website_url',
        'slug',
        'title',
        'description',
        'short_description',
        'delivery_date',
        'sale_start_date',
        'number_of_buildings',
        'government_fee_per',
        'image_path',
        'banner_image_path',
        'display_order',
        'meta',
        'completion_date',
        'location_id',
        'starting_price',
        'status_id',
        'virtual_tour_url',
        'youtube_video_url',
        'launch_date',
        'master_plan',
        'active',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
        'is_exclusive',
        'announcement_date',
        'booking_start_date',
        'construction_start_date',
        'expected_completion_date'
    ];
    protected $hidden = [
        'full_name',
        'title',
        'youtube_video_url'
    ];

    protected $casts = [
        'meta' => 'array',
        'permit_validity' => 'boolean',
    ];

    protected const STATUSES = [
        'Announced / Coming Soon',
        'Pre-Launch / Soft Launch',
        'Launched',
        'Under Construction',
        'Construction Completed',
        'Handover / Ready for Handover',
        'Delayed',
        'Completed',
        'Cancelled',
        'Sold Out',
        'On Hold',
    ];

    protected $logRelations = [
        'location_id' => ['relation' => 'location', 'column' => 'name'],
        'developer_id' => ['relation' => 'developer', 'column' => 'name'],
        'status_id' => ['relation' => 'status', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
        
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['deleted_by_id', 'entity_id']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Project::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
            $model->slug = generateSlug($model->name, Project::class);
        });
        static::updating(function ($model) {
            $model->updated_by_id = auth()->id();
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
        });
    }
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'project_media')->orderBy('display_order', 'asc');
    }

    public function beds(): BelongsToMany
    {
        return $this->belongsToMany(Bed::class, 'project_beds');
    }

    public function paymentPlans()
    {
        return $this->hasMany(ProjectPaymentPlan::class);
    }

    public function paymentPlansWithTrashed()
    {
        return $this->hasMany(ProjectPaymentPlan::class)->withTrashed();
    }

    public function categories()
    {
        return $this->hasMany(ProjectCategory::class);
    }

    public function categoriesWithTrashed()
    {
        return $this->hasMany(ProjectCategory::class)->withTrashed();
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'project_amenities');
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
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'developer_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class, 'project_notes');
    }
}
