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

class Location extends Model
{
    use LogsActivity;
    use LogsRelationships;
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $logBooleans = [
        'active',
    ];
    protected $logRelations = [
        'parent_id' => ['relation' => 'parent', 'column' => 'name'],
        'type_id' => ['relation' => 'type', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
    ];


    protected $fillable = [
        'name',
        'short_name',
        'alias_name',
        'slug',
        'description',
        'level',
        'is_process',
        'longitude',
        'latitude',
        'full_path',
        'full_path_json',
        'alias_full_path',
        'alias_full_path_json',
        'thumbnail_image_path',
        'image_path',
        'banner_image_path',
        'meta',
        'active',
        'parent_id',
        'external_id',
        'type_id',
        'bitrix_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
        'is_match',
        'is_data_found'
    ];

    protected $casts = [
        'meta' => 'array',
        'full_path_json' => 'array',
        'alias_full_path_json' => 'array'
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
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, []))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedData = Location::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedData?->name}";
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'lead_locations');
    }

    // Recursive method to get all ancestors with visited IDs
    public function ancestors($visited = [])
    {
        $ancestors = collect();

        $parent = $this->parent;
        while ($parent && !in_array($parent->id, $visited)) {
            $visited[] = $parent->id;
            $ancestors->push($parent);
            $parent = $parent->parent;
        }

        return $ancestors;
    }

    // Recursive method to get all descendants with visited IDs
    public function descendants($visited = [])
    {
        $descendants = collect();

        $children = $this->children;
        foreach ($children as $child) {
            if (!in_array($child->id, $visited)) {
                $visited[] = $child->id;
                $descendants->push($child);
                $descendants = $descendants->merge($child->descendants($visited));
            }
        }

        return $descendants;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class);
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
