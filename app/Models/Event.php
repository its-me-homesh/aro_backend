<?php

namespace App\Models;

use App\Services\CommonServices\SendNotifications;
use App\Traits\LogsRelationships;
use App\Traits\PreventsDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Event extends Model
{
    use HasFactory;
    use PreventsDeletion;
    use LogsActivity;
    use LogsRelationships;
    use SoftDeletes;



    protected $fillable = [
        'uuid',
        'title',
        'description',
        'location',
        'start_date_time',
        'end_date_time',
        'reminder_date_time',
        'reminder',
        'eventable_type',
        'eventable_id',
        'meta',
        'active',
        'color_code',
        'type_id',
        'user_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $logRelations = [
        'type_id' => ['relation' => 'type', 'column' => 'ref_number'],
        'user_id' => ['relation' => 'user', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_merge(
                array_diff($this->fillable, []), // Remove ID fields
            ))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Event::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} title {$updatedData?->title}";
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
        });
        static::created(function ($model) {
            $notificationService = new SendNotifications();
            $notificationService->sendEventCreatedNotification($model);
        });
        static::updating(function ($model) {
            $model->updated_by_id = auth()->id();
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
            $model->saveQuietly();
        });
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

    public function eventable()
    {
        return $this->morphTo();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'type_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'event_users')->withTimestamps();
    }
}
