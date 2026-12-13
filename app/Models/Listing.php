<?php

namespace App\Models;

use App\Models\Occupancy;
use App\Traits\LogsRelationships;
use App\Traits\PreventsDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use anlutro\LaravelSettings\Facade as Setting;
use App\Services\CommonServices\SendNotifications;

class Listing extends Model
{
    use HasFactory;
    use PreventsDeletion;
    use LogsActivity;
    use LogsRelationships;
    use SoftDeletes;

    protected $connection = 'pgsql';
    

    protected $casts = [
        'meta' => 'array',
        'score_meta' => 'array'
    ];

    protected $appends = [
        'featured_thumbnail_image',
        'built_size_sqm',
        'listing_score',
        'plot_size_sqm',
        'listing_relist_request',
    ];

    protected $fillable = [
        'uuid',
        'old_crm_id',
        'old_crm_ref_number',
        'ref_number',
        'title',
        'title_ar',
        'description',
        'description_ar',
        'purpose',
        'unit_number',
        'title_deed_number',
        'plot_size',
        'built_size',
        'size_unit',
        'entity_id',
        'price',
        'price_frequency',
        'hide_price',
        'changes_pending',
        'service_charges',
        'payment_method',
        'down_payment_price',
        'cheques',
        'completion_status',
        'built_year',
        'floor_number',
        'building_stories',
        'parkings',
        'furnished',
        'status',
        'state',
        'view_360_url',
        'video_url',
        'short_link',
        'availability_date',
        'permit_number',
        'permit_validity',
        'permit_issue_date',
        'permit_expiry_date',
        'permit_qr_image',
        'meta_title',
        'meta_description',
        'is_featured',
        'is_exclusive',
        'exclusive_start_date',
        'exclusive_end_date',
        'contract_start_date',
        'contract_end_date',
        'bed_id',
        'bath_id',
        'location_id',
        'developer_id',
        'project_id',
        'user_id',
        'source_id',
        'category_id',
        'occupancy_id',
        'meta',
        'score_meta',
        'archived_at',
        'published_at',
        'unpublished_at',
        'created_by_id',
        'updated_by_id',
        'crm_last_updated_at'
    ];

    protected static $recordEvents = ['created', 'updated', 'deleted'];

    protected $logRelations = [
        'category_id' => ['relation' => 'category', 'column' => 'name'],
        'occupancy_id' => ['relation' => 'occupancy', 'column' => 'name'],
        'location_id' => ['relation' => 'location', 'column' => 'name'],
        'user_id' => ['relation' => 'user', 'column' => 'name'],
        'entity_id' => ['relation' => 'entity', 'column' => 'name'],
        'bed_id' => ['relation' => 'bed', 'column' => 'name'],
        'bath_id' => ['relation' => 'bath', 'column' => 'name'],
        'source_id' => ['relation' => 'source', 'column' => 'name'],
        'project_id' => ['relation' => 'project', 'column' => 'name'],
        'developer_id' => ['relation' => 'developer', 'column' => 'name'],
        'created_by_id' => ['relation' => 'createdBy', 'column' => 'name'],
        'updated_by_id' => ['relation' => 'updatedBy', 'column' => 'name'],
    ];

    protected $logManyToManyRelations = [];

    protected $logBooleans = [
        'is_featured',
        'is_exclusive',
        'hide_price',
    ];

    public static function boot()
    {


        parent::boot();
        static::creating(function ($model) {
            // Generate the reference number from settings
            $model->uuid = (string)Str::uuid();
            if (!$model->ref_number) {
                $model->ref_number = 'DEF-000001';
                $prefix = self::getPrefix($model->entity_id);
                $number = self::getNextNumberForPrefix($prefix);
                $model->ref_number = $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
            }
            $model->created_by_id = auth()?->id();
        });
        static::created(function ($model) {
            // Generate the reference number from settings
            ListingStatusHistory::create([
                'listing_id' => $model->id,
                'status' => $model->status,
                'note' => $model->note ?? null,
                'ref_number' => $model->ref_number,
                'created_by_id' => auth()?->id(),
            ]);
            if ($model->user_id) {
                $authUser = auth()->user();
                $descriptionParts = [];

                if ($model->user_id) {
                    $newUser = User::find($model->user_id);
                    $descriptionParts[] = "<b>Listing agent</b> assigned as <b>" . ($newUser?->name ?? 'none') . "</b>";
                }

                // Include the auth user's name who performed the action
                $description = implode(', ', $descriptionParts);

                ListingUserHistory::create([
                    'listing_id' => $model->id,
                    'user_id' => $model->user_id,
                    'description' => $description, // Dynamic description with authUser's name
                    'created_by_id' => $authUser?->id,
                ]);
            }
        });
        static::updating(function ($model) {

            $notificationService = new SendNotifications();

            $model->updated_by_id = auth()->id();

            if ($model->status == "Published" && $model->isDirty('status')) {
                $model->published_at = now();
                $notificationService->sendListingPublishedNotification($model);

            }
            if ($model->status == "Unpublished" && $model->isDirty('status')) {
                $model->unpublished_at = now();
                $notificationService->sendListingUnpublishedNotification($model);
            }

            if ($model->is_archived && $model->isDirty('is_archived')) {
                $model->archived_at = now();
            }

            if ($model->isDirty('status') || $model->isDirty('ref_number')) {
                // Create a new ListingStatusHistory record
                ListingStatusHistory::create([
                    'listing_id' => $model->id,
                    'status' => $model->status, // Get the original status
                    'ref_number' => $model->ref_number,
                    'created_by_id' => auth()->id() ?? null
                ]);
            }
            if ($model->isDirty('user_id')) {
                $descriptionParts = [];

                if ($model->isDirty('user_id')) {
                    $oldUser = User::find($model->getOriginal('user_id'));
                    $newUser = User::find($model->user_id);
                    $descriptionParts[] = "<b>Listing agent</b> has been updated from <b>" . ($oldUser?->name ?? 'none') . "</b> to <b>" . ($newUser?->name ?? 'none') . "</b>";
                }
                $description = implode(', ', $descriptionParts);

                ListingUserHistory::create([
                    'listing_id' => $model->id,
                    'description' => $description,
                    'user_id' => $model->user_id,
                    'created_by_id' => auth()->id() ?? null,
                ]);
            }

            if (($model->isDirty('category_id') || $model->isDirty('purpose')) && $model->status == "Draft") {
                $prefix = self::getPrefix($model->entity_id);

                // Use str_contains to check if the current ref_number contains the new prefix
                if (!str_contains($model->ref_number, $prefix)) {
                    $number = self::getNextNumberForPrefix($prefix);
                    $model->ref_number = $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);

                    ListingStatusHistory::create([
                        'listing_id' => $model->id,
                        'status' => $model->status,
                        'ref_number' => $model->ref_number,
                        'created_by_id' => auth()->id(),
                    ]);
                }
            }
        });
        static::deleting(function ($model) {
            $model->deleted_by_id = auth()->id();
        });
    }

    public static function getPrefix($entityId)
    {
        $prefix = null;
        $entity = Entity::find($entityId);
        if ($entity) {
            $prefix = $entity->ref_number;
        }
        return $prefix ? $prefix : 'default';
    }

    public static function getNextNumberForPrefix($prefix)
    {
        $latestListing = DB::table('listings')
            ->where('ref_number', 'like', $prefix . '-%')
            ->orderByRaw("LENGTH(ref_number) DESC, ref_number DESC") // Proper sorting
            ->get();

        // Extract valid numeric references
        $latestNumber = 0;
        foreach ($latestListing as $listing) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', $listing->ref_number, $matches)) {
                $latestNumber = max($latestNumber, (int)$matches[1]);
            }
        }

        return $latestNumber + 1; // Start from the next number
    }


    public const MULITIPLE_RELATIONS_TO_COMPARE =
        [
            'amenities' => [
                'model' => \App\Models\Amenity::class,
                'field' => 'name',
            ],
            'views' => [
                'model' => \App\Models\View::class,
                'field' => 'name',
            ],
            'portals' => [
                'model' => \App\Models\Portal::class,
                'field' => 'name',
            ],
        ];

    public const LISTING_TITLE_SCORE_LENGTH = 50;
    public const LISTING_DESCRIPTION_SCORE_LENGTH = 500;
    public const SINGULAR_RELATIONS_TO_COMPARE =
        [
            'bed_id' => [
                'model' => \App\Models\Bed::class,
                'field' => 'name',
                'relationName' => 'bed_id'
            ],
            'bath_id' => [
                'model' => \App\Models\Bath::class,
                'field' => 'name',
                'relationName' => 'bath_id'
            ],
            'user_id' => [
                'model' => \App\Models\User::class,
                'field' => 'name',
                'relationName' => 'user_id'
            ],
            'location_id' => [
                'model' => \App\Models\Location::class,
                'field' => 'full_path',
                'relationName' => 'location_id'
            ],
        ];

    public const LISTING_STATES = [
        [
            'name' => 'Live',
            'description' => 'The listing is live and publicly visible.',
            'color_code' => '#4caf50', // Example color for live state
            'badge' => 'success', // Example badge type for live state
            'icon' => 'fas fa-eye', // Example icon for live state
        ],
        [
            'name' => 'Pocket',
            'description' => 'The listing is available for private or exclusive view.',
            'color_code' => '#ff9800', // Example color for pocket state
            'badge' => 'warning', // Example badge type for pocket state
            'icon' => 'fas fa-lock', // Example icon for pocket state
        ],
        [
            'name' => 'Developer',
            'description' => 'The listing is for developer use only, not publicly visible.',
            'color_code' => '#607d8b', // Example color for developer state
            'badge' => 'info', // Example badge type for developer state
            'icon' => 'fas fa-tools', // Example icon for developer state
        ],
    ];

    public const LISTING_STATUSES = [
        [
            'name' => 'Draft',
            'description' => 'Draft',
            'color_code' => 'secondary',
            'badge' => 'primary',
            'icon' => 'fas fa-times-circle',
        ],
        [
            'name' => 'Pending',
            'description' => 'Pending',
            'color_code' => '#ef4444',
            'badge' => 'warning',
            'icon' => 'fas fa-times-circle',
        ],
        [
            'name' => 'Published',
            'description' => 'Published',
            'color_code' => '#ef4444',
            'badge' => 'success',
            'icon' => 'fas fa-times-circle',
        ],
        [
            'name' => 'Unpublished Pending',
            'description' => 'Unpublished Pending',
            'color_code' => '#ef4444',
            'icon' => 'fas fa-times-circle',
            'badge' => 'error',
        ],
        [
            'name' => 'Unpublished',
            'description' => 'Unpublished',
            'color_code' => '#ef4444',
            'icon' => 'fas fa-times-circle',
            'badge' => 'error',
        ],
    ];

    public const PF_AMENITY = [
        'AC' => 'CentralA/C & Heating',
        'BA' => 'Balcony',
        'BK' => 'Built-in Kitchen Appliances',
        'BL' => 'View of Landmark',
        'BW' => 'Built-in Wardrobes',
        'CP' => 'Covered Parking',
        'CS' => 'Concierge Service',
        'CV' => 'Community View',
        'LB' => 'Lobby in Building',
        'MR' => "Maid's Room",
        'MS' => 'Maid Service',
        'NH' => 'Near Hotel',
        'PA' => 'Pets Allowed',
        'PG' => 'Private Garden',
        'PJ' => 'Private Jacuzzi',
        'PP' => 'Private Pool',
        'PY' => 'Private Gym',
        'VC' => 'Vastu-compliant',
        'RA' => 'Reception area',
        'SE' => 'Security',
        'SP' => 'Shared Pool',
        'SS' => 'Shared Spa',
        'ST' => 'Study',
        'SY' => 'Shared Gym',
        'VW' => 'View of Water',
        'WC' => 'Walk-in Closet',
        'CO' => "Children's Pool",
        'PR' => "Children's Play Area",
        'BR' => 'Barbecue Area',
        'CR' => 'Conference Room',
        'AN' => 'Available Networked',
        'DN' => 'Dining in building',
        'PN' => 'Pantry',
        'MZ' => 'Mezzanine',
        'Bank/ATM Facility' => 'Bank/ATM Facility',
        'Beach access' => 'Beach Access',
        'Broadband ready' => 'Broadband ready',
        'Business Center' => 'Business Center',
        'Community View' => 'Community View',
        'EO' => 'East orientation',
        'Fully fitted kitchen' => 'Fully fitted kitchen',
        'GB' => 'Gazebo',
        'GF' => 'Ground floor',
        'Intercom' => 'Intercom',
        'Jacuzzi' => 'Jacuzzi',
        'Laundry Service' => 'Laundry Service',
        'Maintenance' => 'Maintenance',
        'Near airport' => 'Near airport',
        'Near Hospital' => 'Near hospital',
        'Near mall' => 'Near mall',
        'Near metro' => 'Near metro',
        'Near mosque' => 'Near mosque',
        'Near public transportation' => 'Near public transportation',
        'Near restaurants' => 'Near restaurants',
        'Near school' => 'Near school',
        'Near supermarket' => 'Near supermarket',
        'Near veterinary' => 'Near veterinary',
        'NO' => 'North orientation',
        'Part furnished' => 'Part furnished',
        'Private garage' => 'Private garage',
        'Public parks' => 'Public park',
        'Satellite/Cable TV' => 'Satellite/Cable TV',
        'Sauna' => 'Sauna',
        'Shops' => 'Shops',
        'SO' => 'South orientation',
        'SR' => 'Steam room',
        'Storage room' => 'Storage room',
        'Tennis courts' => 'Tennis courts',
        'Visitors parking' => 'Visitors parking',
        'WO' => 'West orientation',
        'Wood flooring' => 'Wood flooring',
        'OF' => 'Office',
        'Office Space' => 'Office',
        'Retail' => 'Retail',
        'HA' => 'Hotel Apartment',
        'TH' => 'Townhouse',
        'DX' => 'Duplex',
        'PH' => 'Penthouse',
    ];

    public const PF_PROPERTY_TYPE = [
        'Apartment/Flat' => 'Apartment',
        'AP' => 'Apartment',
        'BU' => 'Bulk Units',
        'BW' => 'Bungalow',
        'CD' => 'Compound',
        'DX' => 'Duplex',
        'FA' => 'Factory',
        'FM' => 'Farm',
        'FF' => 'Full Floor',
        'HA' => 'Hotel Apartment',
        'HF' => 'Half Floor',
        'LC' => 'Labor Camp',
        'LP' => 'Land Residential',
        'Residential Plot' => 'Land Residential',
        'OF' => 'Office Space',
        'BC' => 'Business Centre',
        'PH' => 'Penthouse',
        'RE' => 'Retail',
        'RT' => 'Restaurant',
        'SA' => 'Staff Accommodation',
        'SH' => 'Shop',
        'SR' => 'Showroom',
        'CW' => 'Co-working Space',
        'ST' => 'Storage',
        'TH' => 'Townhouse',
        'VH' => 'Villa',
        'Villa/Townhouse' => 'Villa',
        'WB' => 'Whole Building',
        'WH' => 'Warehouse',
        'Commercial Plot' => 'Land Commercial'
    ];

    public const PAYMENT_METHOD = [
        'cash' => 'Cash',
        'installments' => 'Installments',
    ];

    public function getFeaturedThumbnailImageAttribute()
    {
        return $this->gallery()->orderBy('display_order', 'asc')->pluck('thumbnail_path')->first();
    }

    public function getisLiveAttribute()
    {
        return $this->media()->orderBy('display_order', 'asc')->pluck('thumbnail_path')->first();
    }

    public function occupancy(): BelongsTo
    {
        return $this->belongsTo(Occupancy::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'listing_amenities');
    }

    public function views(): BelongsToMany
    {
        return $this->belongsToMany(View::class, 'listing_views');
    }

    public function bath(): BelongsTo
    {
        return $this->belongsTo(Bath::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(array_merge(
                array_diff($this->fillable, ['old_crm_id', 'old_crm_ref_number']), // Remove ID fields
            ))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    public function listingPermits(): HasMany
    {
        return $this->hasMany(ListingPermit::class);
    }

    public function getBuiltSizeSqmAttribute()
    {
        if ($this->built_size) {
            return number_format($this->built_size * 0.092903, 2, '.', '');
        } else {
            return 0;
        }
    }

    public function getPlotSizeSqmAttribute()
    {
        if ($this->plot_size) {
            return number_format($this->plot_size * 0.092903, 2, '.', '');
        } else {
            return 0;
        }
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        $user = auth()->user();
        $modelName = class_basename($this);
        $modelId = $this->getKey();

        $updatedListing = Listing::withTrashed()->find($modelId);

        return "{$user?->name} {$eventName} a {$modelName} - {$updatedListing?->ref_number}";
    }

    public static function getForbiddenRelations()
    {
        return [];
    }

    public function portals(): BelongsToMany
    {
        return $this->belongsToMany(Portal::class, 'listing_portals')->orderBy('name', 'asc');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function getListingScoreAttribute()
    {
        return $this->calculateScore();
    }

    public function getListingRelistRequestAttribute()
    {
        // return ListingRelist::where('listing_id', $this->id)->where('status', 'pending')->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function calculateScore()
    {
        // Initialize scores for each criterion
        $photoScore = $this->calculatePhotoScore();
        $titleScore = $this->calculateTitleScore();
        $descriptionScore = $this->calculateDescriptionScore();
        $locationScore = $this->calculateLocationScore();

        // Calculate the average score
        $totalScore = ($photoScore + $titleScore + $descriptionScore + $locationScore) / 4;

        // Prepare detailed information
        $details = [
            'photos' => [
                'score' => intval($photoScore),
                'details' => "{$this->media()->count()}/10"
            ],
            'title' => [
                'score' => intval($titleScore),
                'details' => strlen($this->title) . "/" . self::LISTING_TITLE_SCORE_LENGTH
            ],
            'description' => [
                'score' => intval($descriptionScore),
                'details' => strlen($this->description) . "/" . self::LISTING_DESCRIPTION_SCORE_LENGTH
            ],
            'location' => [
                'score' => intval($locationScore),
                'details' => $this->location ? "Assigned" : "Not Assigned"
            ]
        ];

        // Return the total score along with the detailed information
        return [
            'totalScore' => intval($totalScore), // Rounded to two decimal places
            'details' => $details
        ];
    }

    private function calculatePhotoScore()
    {
        $maxPhotos = 10; // Define the maximum number of photos
        $photoCount = $this->media()->whereHas('type', function ($q) {
            $q->where('name', 'Image');
        })->count();
        return min(100, ($photoCount / $maxPhotos) * 100);
    }

    /**
     * Calculate the title score.
     */
    private function calculateTitleScore()
    {
        $maxTitleLength = self::LISTING_TITLE_SCORE_LENGTH; // Define the maximum title length
        $titleLength = strlen($this->title);
        return min(100, ($titleLength / $maxTitleLength) * 100);
    }

    /**
     * Calculate the description score.
     */
    private function calculateDescriptionScore()
    {
        $maxDescriptionLength = self::LISTING_DESCRIPTION_SCORE_LENGTH; // Define the maximum description length
        $descriptionLength = strlen($this->description);
        return min(100, ($descriptionLength / $maxDescriptionLength) * 100);
    }

    /**
     * Calculate the location score.
     */
    private function calculateLocationScore()
    {
        if (!$this->location || !$this?->location?->full_path) {
            return 0; // No location assigned
        }

        // Split the path_name by commas to determine the number of levels
        $levels = count(array_filter(explode(',', $this?->location?->full_path)));

        // Determine the score based on the number of levels
        switch ($levels) {
            case 1:
                $score = 20; // Low score for one level
                break;
            case 2:
                $score = 40; // Moderate score for two levels
                break;
            case 3:
                $score = 60; // Good score for three levels
                break;
            case 4:
                $score = 80; // High score for four levels
                break;
            default:
                $score = 100; // Maximum score for five or more levels
                break;
        }

        return $score;
    }

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function events(): MorphMany
    {
        return $this->morphMany(Event::class, 'eventable');
    }

    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class, 'listing_notes');
    }

    public function getUnitNumberAttribute($value)
    {
        if (\Auth::check()) {
            if (
                auth()->user()->hasPermissionTo('Listings Publish')
                || auth()->user()->hasRole(["Admin", "Super Admin"])
            ) {
                return $value;
            } elseif (!auth()->user()->hasRole(["Admin", "Super Admin"])) {
                $childrensIds = getUserChildrenIdsByID(auth()->user()->id);
                if (in_array($this->user_id, $childrensIds)) {
                    return $value;
                } else {
                    return "****";
                }
            } else {
                return "****";
            }
        } else {
            return $value;
        }
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'listing_documents');
    }

    public function documentsWithTrashed()
    {
        return $this->belongsToMany(Document::class, 'listing_documents')->withTrashed();
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'listing_media')
            ->orderBy('media.display_order');
    }

    public function gallery()
    {
        return $this->media()->whereHas('type', function ($query) {
            $query->where('name', 'Image');
        });
    }

    public function galleryWithTrashed()
    {
        return $this->media()->whereHas('type', function ($query) {
            $query->where('name', 'Image');
        })->withTrashed();
    }

    public function floorPlans()
    {
        return $this->media()->whereHas('type', function ($query) {
            $query->where('name', 'Floor Plan');
        });
    }

    public function floorPlansWithTrash()
    {
        return $this->media()->whereHas('type', function ($query) {
            $query->where('name', 'Floor Plan');
        })->withTrashed();
    }
}
