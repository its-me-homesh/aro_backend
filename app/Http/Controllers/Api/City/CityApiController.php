<?php

namespace App\Http\Controllers\Api\City;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Resources\City\CityResource;
use App\Http\Requests\City\StoreCityRequest;
use App\Http\Requests\City\UpdateCityRequest;
use App\Services\City\CityService;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\{
    State,
    City
};

class CityApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $cityService;

    public function __construct(
        CityService $cityService
    ) {
        $this->cityService = $cityService;
    }

    public function index(Request $request)
    {
        try {

            $cityQuery = City::query();
            $cityQuery = $cityQuery->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(State::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
           
            $relations = [
                'country' => [ 'input_key' => 'country_id', 'lookup_column' => 'uuid' ],
                'state' => [ 'input_key' => 'state_id', 'lookup_column' => 'uuid' ]
            ];


            $filters = $request->input('filters', []);
           
            foreach ($filters as $filter) {
                $cityQuery = $this->getFilteredQuery($cityQuery, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $cityQuery = $this->getFilteredQuery($cityQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $cityQuery->orderBy($sortColumn, $sortDirection);
            $cityQuery->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(City::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $paginatedData = $cityQuery->paginate($perPage, ['*'], 'page', $page);
            
            $data = CityResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Cities retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Cities.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCityRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->cityService->createData($requestData);
            return $this->sendDataResponse(CityResource::make($data), message:'City Created Successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating City.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try{
            $data = City::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(CityResource::make($data), message:'City fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching City.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCityRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $model = City::where('uuid', $uuid)->firstOrFail();
            $data = $this->cityService->updateData($model, $requestData);
            return $this->sendDataResponse(CityResource::make($data), 'City updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating City.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = City::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','City deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting City.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
