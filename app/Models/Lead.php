<?php

namespace App\Models;

use App\Models\LeadStatusHistory;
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

class Lead extends Model
{
    use HasFactory;
    use PreventsDeletion;
    use LogsActivity;
    use LogsRelationships;
    use SoftDeletes;

    protected $connection = 'pgsql';

    protected $appends = [
        'custom_fields',
    ];

    protected $fillable = [
        'uuid',
        'first_name',
        'last_name',
        'name',
        'email',
        'mobile',
        'phone',
        'whatsapp',
        'additional_mobile',
        'additional_email',
        'company',
        'date_of_birth',
        'minimum_budget',
        'maximum_budget',
        'passport_number',
        'passport_expiry',
        'gender',
        'is_archived',
        'source_id',
        'status_id',
        'medium_id',
        'entity_id',
        'meta',
        'note',
        'score_meta',
        'active',
        'user_id',
        'offering_type_id',
        'lead_type',
        'contact_method',
        'finance',
        'country_id',
        'nationality_id',
        'city_id',
        'state_id',
        'listing_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
        'message',
    ];

    protected $casts = [
        'meta' => 'array',
        'score_meta' => 'array',
    ];
    protected static $recordEvents = ['created', 'updated', 'deleted'];

    protected $logRelations = [
        'country_id' => ['relation' => 'country', 'column' => 'name'],
        'state_id' => ['relation' => 'state', 'column' => 'name'],
        'city_id' => ['relation' => 'city', 'column' => 'name'],
        'entity_id' => ['relation' => 'entity', 'column' => 'name'],
        'nationality_id' => ['relation' => 'nationality', 'column' => 'name'],
        'medium_id' => ['relation' => 'medium', 'column' => 'name'],
        'source_id' => ['relation' => 'source', 'column' => 'name'],
        'status_id' => ['relation' => 'status', 'column' => 'name']
    ];

    protected $logBooleans = [
        'active',
        'is_archived',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->name = $model->first_name . ' ' . $model->last_name;
            $model->uuid = (string) Str::uuid();
            $model->created_by_id = auth()->id();
        });

        static::created(function ($model) {
            $status = null;
            if ($model->status_id) {
                $status = Status::find($model->status_id);
            }
            LeadStatusHistory::create([
                'lead_id' => $model->id,
                'status' => $status->name ?? null,
                'note' => $model->note ?? null,
                'created_by_id' => auth()->id(),
            ]);
            if ($model->user_id) {
                $authUser = auth()->user();
                $descriptionParts = [];

                if ($model->user_id) {
                    $newUser = User::find($model->user_id);
                    $descriptionParts[] = "<b>Lead </b> assigned to <b>" . ($newUser?->name ?? 'none') . "</b>";
                }
                // Include the auth user's name who performed the action
                $description = implode(', ', $descriptionParts);

                LeadUserHistory::create([
                    'lead_id' => $model->id,
                    'user_id' => $model->user_id,
                    'description' => $description, // Dynamic description with authUser's name
                    'created_by_id' => $authUser->id,
                ]);
            }
            $type = Type::where("model", "App\\Models\\Event")->where('name','Lead Created')->first();
            if($type){
                Event::create([
                    'eventable_id' => $model->id,
                    'eventable_type' => Lead::class,
                    'title' => "Lead Created",
                    "type_id" => $type->id,
                    "user_id" => $model->user_id,
                    'start_date_time' => now(),
                    'end_date_time' =>  now()->addMinutes(30),
                ]);
            }
            $notificationService = new SendNotifications();
            $notificationService->sendLeadCreatedNotification($model);
        });
        static::updating(function ($model) {
            $model->name = $model->first_name . ' ' . $model->last_name;
            $model->updated_by_id = auth()->id();
            if ($model->isDirty('user_id')) {
                $descriptionParts = [];

                if ($model->isDirty('user_id')) {
                    $oldUser = User::find($model->getOriginal('user_id'));
                    $newUser = User::find($model->user_id);
                    $descriptionParts[] = "<b>Lead user</b> has been updated from <b>" . ($oldUser?->name ?? 'none') . "</b> to <b>" . ($newUser?->name ?? 'none') . "</b>";
                }
                $description = implode(', ', $descriptionParts);

                LeadUserHistory::create([
                    'lead_id' => $model->id,
                    'description' => $description,
                    'user_id' => $model->user_id,
                    'created_by_id' => auth()->id() ?? null,
                ]);
            }
            if ($model->isDirty('status_id')) {
                $status = null;
                if ($model->status_id) {
                    $status = Status::find($model->status_id);
                }
                // Create a new ListingStatusHistory record
                LeadStatusHistory::create([
                    'lead_id' => $model->id,
                    'status' => $status->name ?? null, // Get the original status
                    'note' => $model->note ?? null,
                    'created_by_id' => auth()->id() ?? null
                ]);
            }
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
        });
    }

    // public function names(): MorphMany
    // {
    //     return $this->morphMany(Name::class, 'nameable');
    // }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['updated_by_id', 'meta']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedLead = Lead::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedLead?->name}";
    }

    public function languages(): MorphToMany
    {
        return $this->morphToMany(Language::class, 'languageable');
    }

    public static function getForbiddenRelations()
    {
        return [];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }
    public function preferences(): HasMany
    {
        return $this->hasMany(LeadPreference::class);
    }
    public function preferencesWithTrashed(): HasMany
    {
        return $this->hasMany(LeadPreference::class)->withTrashed();;
    }
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
    public function medium(): BelongsTo
    {
        return $this->belongsTo(Medium::class, 'medium_id');
    }

    // public function locations(): BelongsToMany
    // {
    //     return $this->belongsToMany(Location::class, 'lead_locations');
    // }

    public function locations()
    {
        return $this->hasManyThrough(
            Location::class,
            LeadPreferenceLocation::class,
            'lead_id',          // Foreign key on lead_preference_locations
            'id',               // Foreign key on locations
            'id',               // Local key on leads
            'location_id'       // Local key on lead_preference_locations
        );
    }

    public function types(): BelongsToMany
    {
        return $this->belongsToMany(Type::class, 'lead_types');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    // public function tags(): MorphToMany
    // {
    //     return $this->morphToMany(Tag::class, 'taggable');
    // }
    public function events(): MorphMany
    {
        return $this->morphMany(Event::class, 'eventable');
    }

    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class, 'lead_notes');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'lead_documents');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'lead_media');
    }

    public function getCustomFieldsAttribute()
    {
        $hasCustomField = in_array(static::class, setting('custom_field_models', []));
        if (!$hasCustomField) {
            return [];
        }
        $array = $this->customFieldsValues()
            ->join('custom_fields', 'custom_fields.id', '=', 'custom_field_values.custom_field_id')
            ->select(['value', 'view', 'name'])
            ->get()->toArray();

        return convertToAssoc($array, 'name');
    }

    public function customFieldsValues(): MorphMany
    {
        return $this->morphMany('App\Models\CustomFieldValue', 'customizable');
    }

    public function offeringType(): BelongsTo
    {
        return $this->belongsTo(OfferingType::class, 'offering_type_id');
    }
}
