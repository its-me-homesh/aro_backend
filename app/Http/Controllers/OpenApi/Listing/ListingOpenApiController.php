<?php

namespace App\Http\Controllers\OpenApi\Listing;

use App\Http\Controllers\Controller;
use App\Http\Resources\Listing\ListingViewResource;
use App\Http\Resources\Open\Listing\ListingListOpenResource;
use App\Http\Resources\Open\Listing\ListingViewOpenResource;
use App\Models\Entity;
use App\Models\Listing;
use App\Models\Type;
use App\Services\Listing\ListingViewPermission;
use App\Services\Listing\LocationService;
use App\Services\Open\Listing\ListingOpenService;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Traits\LogsRelationships;
use Illuminate\Http\Request;

class ListingOpenApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    protected $listingService;
    protected $locationService;
    protected $listingViewPermission;

    /**
     * Display a listing of the resource.
     */

    public function __construct(
        ListingOpenService    $listingService,
        LocationService       $locationService,
        ListingViewPermission $listingViewPermission,
    )
    {
        $this->listingService = $listingService;
        $this->locationService = $locationService;
        $this->listingViewPermission = $listingViewPermission;
    }

    public function index(Request $request)
    {
        $request->validate([
            'with' => 'nullable|array',
            'entity' => 'nullable|exists:entities,slug',
            'filters' => 'nullable|array',
            'filters.*.field' => 'required|string',
            'filters.*.value' => 'nullable|string',
            'filters.*.operator' => 'nullable|string',
        ]);

        try {
            $request['with'] = collect($request->input('with', []))->merge(['user', 'user.entities'])->toArray();

            $entityId = Entity::where('slug', $request->entity)->where('active', true)->firstOrFail()->id;

            $query = $this->listingService->getListingsQuery($request, $entityId);

            $filters = $request->input('filters', []);
            // $filters = $this->replaceUuidWithIdFromFilters($request->input('filters', []));

            // Define the relations and their respective fields to search in
            $relations = [
                'user' => 'id',
                'portals' => 'portals.id',
                'views' => 'views.id',
                'amenities' => 'id',
                'marketedBy' => 'id',
                'referredBy' => 'id',
                'createdBy' => 'id',
                'updatedBy' => 'id',
            ];

            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            // Get the search query and search fields from the request
            $searchQuery = $request->input('searchTerm');
            $searchFields = ['title', 'ref_number', 'price', 'uuid', 'unit_number', 'purpose', 'plot_size', 'built_size', 'size_unit'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            $sortColumn = request()->input('sortBy', 'updated_at') ?? 'updated_at'; // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc') ?? "desc";
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $listingsPaginated = $query
                ->when($request->listing_category_type, function ($q) use ($request) {
                    $typeId = Type::where('model', \App\Models\Category::class)
                        ->where('name', $request->listing_category_type)
                        ->first()->id ?? null;
                    $q->when($typeId, function ($q) use ($typeId) {
                        $q->whereHas('category', function ($q) use ($typeId) {
                            $q->where('type_id', $typeId);
                        });
                    });
                })
                ->orderBy($sortColumn, $sortDirection)
                ->paginate($perPage, ['*'], 'page', $page);

            $transformedListings = ListingListOpenResource::collection($listingsPaginated)->toArray($request);
            return $this->sendPaginationResponse($transformedListings, totalRecords: $listingsPaginated->total(), page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException(error: 'Something went wrong, please contact administrator.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */

    public function show(Request $request, $refNumber)
    {
        $request->validate([
            'with' => 'nullable|array',
            'entity' => 'required|exists:entities,slug',
        ]);
        try {
            $entity = Entity::where('slug', $request->entity)->where('active', true)->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            $query = $this->listingService->viewListingQuery($request, $refNumber, $entity->id);

            $listing = $query->first();

            if (!$listing) {
                return $this->sendException(message: trans('errors.Listing not found'), status: 404);
            }

            return $this->sendDataResponse(ListingViewOpenResource::make($listing));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
