<?php

namespace App\Http\Controllers\Api\Status;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Resources\Status\StatusResource;
use App\Http\Requests\Status\StoreStatusRequest;
use App\Http\Requests\Status\UpdateStatusRequest;
use App\Services\Status\StatusService;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use App\Models\Status;

class StatusApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $statusService;

    public function __construct(
        StatusService $statusService
    ) {
        $this->statusService = $statusService;
    }

    public function index(Request $request)
    {
        try {
            $query = Status::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Status::class, $relation);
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
                    return method_exists(Status::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            
            $data = StatusResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'status retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving status.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
    public function store(StoreStatusRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->statusService->createData($requestData);

            return $this->sendDataResponse(StatusResource::make($data), message:'status Created Successfully', status: Response::HTTP_CREATED);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating status.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }       
    }
    public function show(Request $request, $uuid)
    {
        try{
            
            $data = Status::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(StatusResource::make($data), message:'status fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching status.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function update(UpdateStatusRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $model = Status::where('uuid', $uuid)->firstOrFail();
            
            $data = $this->statusService->updateData($model, $requestData);

            return $this->sendDataResponse(StatusResource::make($data), 'status updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating status.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    public function destroy(string $uuid)
    {
        try {
            $data = Status::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','status deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting status.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
