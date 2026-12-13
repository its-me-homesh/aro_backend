<?php

namespace App\Http\Controllers\Api\Amenity;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Amenity;
use App\Http\Resources\Amenity\AmenityResource;
use App\Http\Resources\Amenity\AmenityMiniResource;
use App\Http\Requests\Amenity\StoreAmenityRequest;
use App\Http\Requests\Amenity\UpdateAmenityRequest;
use App\Services\Amenity\AmenityService;


class AmenityApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $amenityService;

    public function __construct(
        AmenityService $amenityService
    ) {
        $this->amenityService = $amenityService;
    }


    public function index(Request $request)
    {
        try {
            $query = Amenity::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Amenity::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
    
            $filters = $request->input('filters', []);

            $relations = [];
           
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            /*
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Amenity::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
            */
            $data = $query->get();
          
            return $this->sendDataResponse(AmenityMiniResource::collection($data), 'Amenities retrieved successfully.');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Amenities.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAmenityRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->amenityService->createData($requestData);
            return $this->sendDataResponse(AmenityResource::make($data), message:'Amenity Created Successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Amenity.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try{
            $data = Amenity::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(AmenityResource::make($data), message:'Amenity fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Amenity.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAmenityRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $model = Amenity::where('uuid', $uuid)->firstOrFail();
            $data = $this->amenityService->updateData($model, $requestData);
            return $this->sendDataResponse(AmenityResource::make($data), 'Amenity updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Amenity.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = Amenity::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Amenity deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting Amenity.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
