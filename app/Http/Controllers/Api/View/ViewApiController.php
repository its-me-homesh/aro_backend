<?php

namespace App\Http\Controllers\Api\View;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\View;
use App\Http\Resources\View\ViewResource;
use App\Http\Resources\View\ViewMiniResource;
use App\Http\Requests\View\StoreViewRequest;
use App\Http\Requests\View\UpdateViewRequest;

class ViewApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    public function index(Request $request)
    {
        try {
            $query = View::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(View::class, $relation);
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
          
            return $this->sendDataResponse(ViewMiniResource::collection($data), 'Views retrieved successfully.');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving Views.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreViewRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = View::create($requestData);

            return $this->sendDataResponse(ViewResource::make($data), message:'Views Created Successfully');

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
            $data = View::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(ViewResource::make($data), message:'Views fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching Views.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateViewRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $data = View::where('uuid', $uuid)->firstOrFail();
            $data->update($requestData);
            return $this->sendDataResponse(ViewResource::make($data), 'Views updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating Views.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = View::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','Views deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting Views.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
