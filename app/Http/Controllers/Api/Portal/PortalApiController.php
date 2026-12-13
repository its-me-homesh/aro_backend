<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Resources\Portal\PortalResource;
use App\Http\Requests\Portal\StorePortalRequest;
use App\Http\Requests\Portal\UpdatePortalRequest;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Portal;

class PortalApiController extends Controller
{
    use FiltersTrait, FilesTrait;

    public function index(Request $request)
    {
        try {
            $query = Portal::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Portal::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
           
            $relations = [];

            $filters = $request->input('filters', []);
           
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Portal::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $paginatedData = $query->paginate($perPage, ['*'], 'page', $page);
           
            $portals = PortalResource::collection($paginatedData);
            
            return $this->sendPaginationResponse($portals, 'Portals retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Portals.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
    public function store(StorePortalRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = Portal::create($requestData);

            return $this->sendDataResponse(PortalResource::make($data), message:'Portal Created Successfully', status: Response::HTTP_CREATED);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Portal.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }       
    }
    public function show(Request $request, $uuid)
    {
        try{
            
            $data = Portal::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(PortalResource::make($data), message:'Portal fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Portal.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function update(UpdatePortalRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $data = Portal::where('uuid', $uuid)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(PortalResource::make($data), 'Portal updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Portal.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function destroy(string $uuid)
    {
        try {
            $data = Portal::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Portal deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
