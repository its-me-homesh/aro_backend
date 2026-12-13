<?php

namespace App\Http\Controllers\Api\Bath;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\Bath\StoreBathRequest;
use App\Http\Requests\Bath\UpdateBathRequest;
use App\Http\Resources\Bath\BathResource;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Bath;

use Illuminate\Support\Facades\Log;

class BathApiController extends Controller
{
    use FiltersTrait, FilesTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $bathQuery = Bath::query();
            $bathQuery = $bathQuery->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Bath::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            $filters = $request->input('filters', []);
            $relations = [];
           
            foreach ($filters as $filter) {
                $bathQuery = $this->getFilteredQuery($bathQuery, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name'];

            // Apply the search query to the query
            if ($searchQuery) {
                $bathQuery = $this->getFilteredQuery($bathQuery, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            $bathQuery->orderBy($sortColumn, $sortDirection);
            $bathQuery->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Bath::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $paginatedData = $bathQuery->paginate($perPage, ['*'], 'page', $page);
;           
            $data = BathResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Baths retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving countries.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBathRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = Bath::create($requestData);

            return $this->sendDataResponse(BathResource::make($data), message:'Bed Created Successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating Bath.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try{
            $data = Bath::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(BathResource::make($data), message:'Bath fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Bath.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBathRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $data = Bath::where('uuid', $uuid)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(BathResource::make($data), 'Bath updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Bath.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = Bath::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Bath deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
