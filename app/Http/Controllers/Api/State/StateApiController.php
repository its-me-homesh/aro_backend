<?php

namespace App\Http\Controllers\Api\State;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\State\StoreStateRequest;
use App\Http\Requests\State\UpdateStateRequest;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\State\StateResource;
use App\Services\State\StateService;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;

use App\Models\{
    Country,
    State,
};

class StateApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $stateService;

    public function __construct(
        StateService $stateService
    ) {
        $this->stateService = $stateService;
    }


    public function index(Request $request)
    {
        try {

            $query = State::query();
            $query = $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(State::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            
            $relations = [
                'country' => [ 'input_key' => 'country_id', 'lookup_column' => 'uuid' ]
            ];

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
            $sortDirection = request()->input('orderBy', 'desc');
            $query->orderBy($sortColumn, $sortDirection);
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Country::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);

            $data = StateResource::collection($dataPaginated);
            return $this->sendPaginationResponse($data, 'States retrieved successfully.', page: $page, perPage: $perPage);
            
        }catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving states.', $exception->getMessage(), 500, $exception->getLine(), $exception->getFile());
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStateRequest $request)
    {
        try{
            $requestData = $request->validated();
            $data = $this->stateService->createData($requestData);
            return $this->sendDataResponse(StateResource::make($data), message:'State Created Successfully', status: Response::HTTP_CREATED);

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while creating State.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try{
            $data = State::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            return $this->sendDataResponse(StateResource::make($data), message:'State fetched successfully');

        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while fetching State.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateStateRequest $request, $uuid)
    {
        try {
            $requestData = $request->validated();
            $model = State::where('uuid', $uuid)->firstOrFail();
            $data = $this->stateService->updateData($model, $requestData);
            return $this->sendDataResponse(StateResource::make($data), 'State updated successfully');
        } catch (\Exception $exception) {
            return $this->sendException('Error', 'An error occurred while updating State.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $data = State::where('uuid', $uuid)->firstOrFail();
            $data->delete();
            return $this->sendSuccessResponse('Success','State deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting State.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }
}
