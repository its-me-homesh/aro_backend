<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsRelationships;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
class ProjectCategoryBed extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = "pgsql";

    protected $fillable = [
        'project_id',
        'bed_id',
        'project_category_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];

    protected $logRelations = [
        'project_id' => ['relation' => 'project', 'column' => 'name'],
        'bed_id' => ['relation' => 'bed', 'column' => 'name'],
        'project_category_id' => ['relation' => 'projectCategory', 'column' => 'id'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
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
    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = ProjectCategoryBed::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} id {$updatedData?->id}";
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, []))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function projectCategory(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function groups()
    {
        return $this->hasMany(ProjectCategoryBedGroup::class);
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
