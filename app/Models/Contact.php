<?php

namespace App\Models;

use App\Traits\LogsRelationships;
use App\Traits\PreventsDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Contact extends Model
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
        'phone',
        'email',
        'mobile',
        'whatsapp',
        'additional_mobile',
        'company',
        'date_of_birth',
        'passport',
        'passport_expiry',
        'gender',
        'source_id',
        'contact_type',
        'license_number',
        'entity_id',
        'medium_id',
        'meta',
        'active',
        'country_id',
        'nationality_id',
        'is_archived',
        'city_id',
        'state_id',
        'created_by_id',
        'updated_by_id',
        'deleted_by_id',
    ];
    protected static $recordEvents = ['created', 'updated', 'deleted'];

    protected $logRelations = [
        'country_id' => ['relation' => 'country', 'column' => 'name'],
        'state_id' => ['relation' => 'state', 'column' => 'name'],
        'city_id' => ['relation' => 'city', 'column' => 'name'],
        'nationality_id' => ['relation' => 'nationality', 'column' => 'name'],
        'medium_id' => ['relation' => 'medium', 'column' => 'name'],
        'source_id' => ['relation' => 'source', 'column' => 'name'],
        'entity_id' => ['relation' => 'entity', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
        'deleted_by_id' => ['relation' => 'deletedBy', 'column' => 'name'],
    ];
    protected $casts = [
        'meta' => 'array'
    ];
    protected $logManyToManyRelations = [
        'types' => ['relation' => 'types', 'column' => 'name'],
        'users' => ['relation' => 'users', 'column' => 'name'],
        'tags' => ['relation' => 'tags', 'column' => 'name'],
        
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
            $model->mobile = str_replace(" ", "", $model->mobile);
            $model->additional_mobile = str_replace(" ", "", $model->additional_mobile);
            $model->phone = str_replace(" ", "", $model->phone);
            $model->whatsapp = str_replace(" ", "", $model->whatsapp);
            $model->created_by_id = auth()->id();
        });
        static::updating(function ($model) {
            $model->name = $model->first_name . ' ' . $model->last_name;
            $model->updated_by_id = auth()->id();
            $model->mobile = str_replace(" ", "", $model->mobile);
            $model->additional_mobile = str_replace(" ", "", $model->additional_mobile);
            $model->phone = str_replace(" ", "", $model->phone);
            $model->whatsapp = str_replace(" ", "", $model->whatsapp);
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
        });
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['updated_by_id', 'meta']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function names()
    {
        return $this->morphMany(Name::class, 'nameable');
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedContact = Contact::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedContact?->name}";
    }

    public function languages()
    {
        return $this->morphToMany(Language::class, 'languageable');
    }

    public static function getForbiddenRelations()
    {
        return [];
    }
    public function source()
    {
        return $this->belongsTo(Source::class);
    }
    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function medium()
    {
        return $this->belongsTo(Medium::class, 'medium_id');
    }

    public function types()
    {
        return $this->belongsToMany(Type::class, 'contact_types');
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }
    public function nationality()
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }
    public function city()
    {
        return $this->belongsTo(City::class);
    }
    public function state()
    {
        return $this->belongsTo(State::class);
    }
    public function users()
    {
        return $this->belongsToMany(User::class, 'contact_users');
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

    // public function tags()
    // {
    //     return $this->morphToMany(Tag::class, 'taggable');
    // }
    // public function events()
    // {
    //     return $this->morphMany(Event::class, 'eventable');
    // }

    public function notes()
    {
        return $this->belongsToMany(Note::class, 'contact_notes');
    }

    // public function documents()
    // {
    //     return $this->belongsToMany(Document::class, 'contact_documents');
    // }

    public function media()
    {
        return $this->belongsToMany(Media::class, 'contact_media');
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
}
