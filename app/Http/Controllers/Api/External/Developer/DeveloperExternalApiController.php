<?php

namespace App\Http\Controllers\Api\External\Developer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Developer\StoreDeveloperRequest;
use App\Http\Requests\Developer\UpdateDeveloperRequest;
use App\Http\Resources\Developer\DeveloperResource;


use App\Http\Resources\External\Developer\DeveloperExternalResource;
use App\Models\Developer;
use App\Models\Project;
// Includes
use App\Models\Module;
use App\Models\ModuleSetting;
use App\Models\Note;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Activitylog\Models\Activity;
use App\Traits\LogsRelationships;
use App\Services\Developer\DeveloperService;

class DeveloperExternalApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    use LogsRelationships;

    protected $service;

    public function __construct(
        DeveloperService $service
    ) {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers List')) {
                return $this->sendPermissionDenied();
            }
            $query = Developer::query();

            $relations = [
                'projects' => 'uiid'
            ];

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'slug', 'description'];
            $filters = $request->input('filters', []);
            // Apply the filters to the query
            foreach ($filters as $filter) {

                $query = $this->getFilteredQuery($query, $filter, $relations);

            }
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

                // Filter the relations that exist in the developer model
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(Developer::class, $relation); // Check if the relation exists on the model
                })->toArray();
                // Load only valid relations
                return $query->with($validRelations);
            });
            $dataPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $data = DeveloperExternalResource::collection($dataPaginated);

            return $this->sendPaginationResponse($data, 'Developers retrieved successfully.', page: $page, perPage: $perPage);

        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StoreDeveloperRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Create')) {
                return $this->sendPermissionDenied();
            }
            $requestData = $request->validated();

            $developer = Developer::create($requestData);

            return $this->sendDataResponse(DeveloperExternalResource::make($developer), 'Developer created successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function show($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers View')) {
                return $this->sendPermissionDenied();
            }
            $developer = Developer::where('uuid', $uuid)->firstOrFail();
            $developer->load(['state', 'country']);
            $data = new DeveloperExternalResource($developer);
            return $this->sendDataResponse($data, 'Developer fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(UpdateDeveloperRequest $request, $uuid)
    {

        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Edit')) {
                return $this->sendPermissionDenied();
            }

            $requestData = $request->validated();
            $model = Developer::where('uuid', $uuid)->firstOrFail();
            $data = $this->service->update($model, $requestData);
            return $this->sendDataResponse(DeveloperExternalResource::make($data), 'Developer updated successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Developers Delete')) {
                return $this->sendPermissionDenied();
            }
            $developer = Developer::where('uuid', $uuid)->firstOrFail();
            $developer->delete();
            return $this->sendSuccessResponse('Success','Developer deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

}
