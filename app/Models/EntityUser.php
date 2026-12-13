<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\SoftDeletes;
use anlutro\LaravelSettings\Facade as Setting;
use Illuminate\Support\Facades\Log;

class EntityUser extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $fillable = [
        'entity_id',
        'user_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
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

        $updatedData = EntityUser::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['updated_by_id']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->created_by_id = auth()->id();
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
    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
