<?php

namespace App\Http\Controllers\Api\OfferingType;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Resources\OfferingType\OfferingTypeResource;
use App\Http\Requests\OfferingType\StoreOfferingTypeRequest;
use App\Http\Requests\OfferingType\UpdateOfferingTypeRequest;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\OfferingType;

class OfferingTypeApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    public function index(Request $request)
    {
        try {
            $query = OfferingType::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(OfferingType::class, $relation);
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
                    return method_exists(offeringType::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            
            $data = OfferingTypeResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'OfferingTypes retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving OfferingTypes.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
    public function store(StoreOfferingTypeRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = OfferingType::create($requestData);

            return $this->sendDataResponse(OfferingTypeResource::make($data), message:'offeringType Created Successfully', status: Response::HTTP_CREATED);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating OfferingTypes.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }       
    }
    public function show(Request $request, $uuid)
    {
        try{
            
            $data = OfferingType::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(OfferingTypeResource::make($data), message:'offeringType fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching OfferingTypes.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function update(UpdateOfferingTypeRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $data = OfferingType::where('uuid', $uuid)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(OfferingTypeResource::make($data), 'offeringType updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating OfferingTypes.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function destroy(string $uuid)
    {
        try {
            $data = OfferingType::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','offeringType deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting offeringType.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
