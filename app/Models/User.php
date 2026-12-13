<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\EmailVerificationNotification as CustomVerifyEmail;
use App\Traits\LogsRelationships;
use App\Traits\PreventsDeletion;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Models\Permission;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\Log;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use Notifiable;
    use HasFactory;
    use PreventsDeletion;
    use HasRoles {
        hasPermissionTo as protected traitHasPermissionTo;
    }
    use SoftDeletes;
    use Notifiable;
    use LogsActivity;
    use LogsRelationships;

    // define database connection
    protected $connection = 'pgsql';

    protected static $recordEvents = ['created', 'updated', 'deleted'];

    protected $logRelations = [
        'country_id' => ['relation' => 'country', 'column' => 'name'],
        'state_id' => ['relation' => 'state', 'column' => 'name'],
        'city_id' => ['relation' => 'city', 'column' => 'name'],
        'parent_id' => ['relation' => 'parent', 'column' => 'name'],
        'nationality_id' => ['relation' => 'nationality', 'column' => 'name'],
        'department_id' => ['relation' => 'department', 'column' => 'name'],
    ];

    protected $logBooleans = [
        'active',
        'api_access',
    ];


    protected $fillable = [
        'uuid',
        'title',
        'passport_expiry',
        'first_name',
        'last_name',
        'name',
        'designation',
        'email',
        'additional_email',
        'mobile',
        'additional_mobile',
        'whatsapp',
        'date_of_birth',
        'website_url',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'linkedin_url',
        'tg_username',
        'tg_chat_id',
        'aro_id',
        'bio',
        'license_no',
        'thumbnail_image_path',
        'image_path_original',
        'image_path',
        'banner_image_path',
        'parent_id',
        'country_id',
        'nationality_id',
        'city_id',
        'state_id',
        'gender',
        'department_id',
        'public_profile_id',
        'password',
        'api_access',
        'active',
        'user_type',
        'email_verified_at',
    ];
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'image_path' => 'array',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'custom_fields',
    ];
    protected $with = ['entities'];

    /**
     * Check if the user has permission or is a Super Admin.
     *
     * @param string|array $permissions
     * @return bool
     */
    public function hasPermissionTo($permission, $entityId = null): bool
    {
        // Check if the user has the Super Admin role
        if ($this->hasRole('Super Admin')) {
            return true;
        }

        try {
            // Check if the permission with the specified name and entity_id exists
            $permissionQuery = Permission::where('name', $permission)->when($entityId, function ($q) use ($entityId) {
                $q->whereHas('entity', function ($q) use ($entityId) {
                    $q->where('id', $entityId)->where('active', true);
                });
            });
            $permissionInstance = $permissionQuery->first();
            if (!$permissionInstance) {
                return false;
            }

            $hasPermission = DB::table('role_has_permissions')
                ->where('permission_id', $permissionInstance->id)
                ->whereIn('role_id', $this->roles->pluck('id'))
                ->exists();
            return $hasPermission;
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
            return false;
        }
    }


    public static function boot()
    {
        parent::boot();
        static::creating(function ($user) {
            $user->name = $user->first_name . ' ' . $user->last_name;
            $user->uuid = (string) Str::uuid();
            $user->created_by_id = auth()->id();
        });
        static::updating(function ($user) {
            $user->name = $user->first_name . ' ' . $user->last_name;
            $user->updated_by_id = auth()->id();
        });
    }

    public function getThumbnailImagePathAttribute($thumbnail)
    {
        return $thumbnail ?? "https://ui-avatars.com/api/?name=" . urlencode($this->name ?? $this->first_name) . "&color=7F9CF5&background=EBF4FF";
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_diff($this->fillable, ['updated_by_id']))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getPermissionsByEntity($entityId)
    {
        return $this->permissions()->where('entity_id', $entityId)->get();
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedUser = User::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} named {$updatedUser?->name}";
    }
    public static function getForbiddenRelations()
    {
        return [];
    }

    public function nationality()
    {
        return $this->belongsTo(Country::class, 'nationality_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function contacts()
    {
        return $this->belongsToMany(Contact::class, 'contact_users')->withPivot('created_at');
    }

    

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }
    public function children()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'entity_tag_user')->withPivot('entity_id')->withTimestamps();
    }
    public function entities()
    {
        return $this->belongsToMany(Entity::class, 'entity_users')->where('entities.active', true)->withPivot('created_by_id', 'created_at', 'updated_at');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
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

    public function publicProfile()
    {
        return $this->belongsTo(User::class, 'public_profile_id');
    }

    public function customFieldsValues(): MorphMany
    {
        return $this->morphMany('App\Models\CustomFieldValue', 'customizable');
    }
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'user_media')
            ->orderBy('media.display_order');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'user_documents');
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'user_languages');
    }

    public function sendPasswordResetNotification($token)
    {
        $url = config('app.frontend_url') . "/reset-password?token=$token&email=" . urlencode($this->email);
        $this->notify(new \App\Notifications\ResetPasswordNotification($url, $this->name));
    }
    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomVerifyEmail);
    }

}
