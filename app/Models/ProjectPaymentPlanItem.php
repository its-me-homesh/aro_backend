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
use Illuminate\Support\Facades\Log;

class ProjectPaymentPlanItem extends Model
{

    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $fillable = [
        'uuid',
        'project_id',
        'project_payment_plan_id',
        'milestone',
        'property_value',
        'payment_date',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id'

    ];

    protected $logRelations = [
        'project_id' => ['relation' => 'project', 'column' => 'name'],
        'project_payment_plan_id' =>['relation' => 'paymentPlan', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
        
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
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

        $updatedData = ProjectPaymentPlanItem::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} id {$updatedData?->id}";
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, []))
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
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(ProjectPaymentPlan::class, 'project_payment_plan_id');
    }

    public function details()
    {
        return $this->hasMany(ProjectPaymentPlanItemDetail::class, 'project_payment_plan_item_id');
    }

}
