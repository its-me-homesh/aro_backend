<?php

namespace App\Http\Controllers\Api\Location;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Traits\LogsRelationships;

// Location
use App\Http\Requests\Location\StoreLocationRequest;

// Resources
use App\Http\Resources\Location\LocationResource;

// Models
use Spatie\Activitylog\Models\Activity;
use App\Models\Location;

class LocationApiController extends Controller
{
    use FiltersTrait;
    
    public function index(Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations View')) {
                return $this->sendPermissionDenied();
            }
            $locationsQuery = Location::query();

            $locationsQuery = $locationsQuery->when($request->with, function ($q, $with) {
                return $q->with($with);
            });

            $relations = [];

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'slug', 'description'];
            $filters = $request->input('filters', []);
            // Apply the filters to the query
            foreach ($filters as $filter) {
                $locationsQuery = $this->getFilteredQuery($locationsQuery, $filter, $relations);
            }
            // Apply the search query to the query
            if ($searchQuery) {
                $locationsQuery = $this->getFilteredQuery($locationsQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            if ($sortColumn === 'type') {
                $locationsQuery->leftJoin('types', 'locations.type_id', '=', 'types.id')->orderBy('types.name', $sortDirection);
            }else {
                $locationsQuery->orderBy($sortColumn, $sortDirection);
            }
            $locationsPaginated = $locationsQuery->paginate($perPage, ['*'], 'page', $page);
            $locations = LocationResource::collection($locationsPaginated);

            return $this->sendPaginationResponse($locations, page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StoreLocationRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations Create')) {
                return $this->sendPermissionDenied();
            }
            $data = $request->validated();
            $data['slug'] = Str::slug($data['full_path']);
            $location = Location::create($data);

            return $this->sendDataResponse(LocationResource::make($location), 'Location created successfully', status: Response::HTTP_CREATED );
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function show($id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations View')) {
                return $this->sendPermissionDenied();
            }
            $location = Location::with('parent', 'type')->find($id);
            $data = new LocationResource($location);
            return $this->sendDataResponse($data, 'Location fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(StoreLocationRequest $request, $id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations Update')) {
                return $this->sendPermissionDenied();
            }
            $data = $request->validated();
            $location = Location::find($id);
            $oldName = $location->name;
            $location->update($data);

            return $this->sendDataResponse(LocationResource::make($location), 'Location updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Locations Delete')) {
                return $this->sendPermissionDenied();
            }
            $location = Location::find($id);

            $location->delete();
            return $this->sendSuccessResponse(message:'Location deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getLocationActivityLogs(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'id' => 'required|exists:locations,id',
                'created_at' => 'nullable|date_format:Y-m-d'
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $location = Location::where('id', $request->id)->first() ?? [];

            if (empty($location) || $authUser->cannot('Locations Activity Logs')) {
                return $this->sendPermissionDenied();
            }
            $logs = Activity::where('subject_type', "App\Models\Location")
                ->where('subject_id', $location->id)
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where(function ($q) use ($term) {
                        $q->where('properties', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE', "%$term%");
                    });
                })
                ->when($request->created_at, function ($q, $created_at) {
                    $q->whereDate('created_at', "<=", $created_at);
                })
                ->with('causer')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return $this->sendPaginationResponse($logs);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function getAllMappedLocations()
    {
        try {
         
            $locations = Location::whereNotNull('alias_name')
                ->select('id', 'name', 'alias_name', 'full_path', 'parent_id')
                ->orderBy('name', 'asc')
                ->get();

            return $this->sendDataResponse(LocationResource::collection($locations), 'Mapped locations fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
