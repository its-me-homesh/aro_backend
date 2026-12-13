<?php

namespace App\Http\Controllers\Api\External\Entity;

use App\Http\Controllers\Controller;
use App\Http\Resources\External\Entity\EntityExternalResource;
use App\Http\Resources\External\Entity\EntityMiniExternalResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;

// Services
use  App\Services\Entity\EntityService;

// Resource
use App\Http\Resources\User\UserMiniResource;
use App\Http\Requests\Entity\{
    StoreEntityRequest,
    UpdateEntityRequest,
    GetEntityRequest,
    GetEntityActivityLogRequest
};

// Models
use App\Models\Entity;
use App\Models\User;

class EntityExternalApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $entityService;

    public function __construct(
        EntityService $entityService
    ) {
        $this->entityService = $entityService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(GetEntityRequest $request)
    {
        try {

            $request['with'] = collect($request->input('with', []))->toArray();
            $authUser = auth()->user();

            $query = $this->entityService->getEntitiesQuery($authUser, $request);

            $relations = [
                'createdBy' => 'id',
                'updatedBy' => 'id',
                'deletedBy' => 'id',
                'country' => 'id',
                'state' => 'id',
                'city' => 'id',
            ];

            $filters = $request->input('filters', []);
            // $filters = $this->replaceUuidWithIdFromFilters($request->input('filters', []));
            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'legal_name', 'slug', 'description'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $sortColumn = request()->input('sortBy', 'id'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'asc');
            if ($sortColumn === 'updated_by' || $sortColumn === 'updatedBy') {
                $query->leftJoin('users as updater', 'entities.updated_by_id', '=', 'updater.id')
                    ->orderBy('updater.name', $sortDirection);
            } elseif ($sortColumn === 'created_by' || $sortColumn === 'createdBy') {
                $query->leftJoin('users as creator', 'entities.created_by_id', '=', 'creator.id')
                    ->orderBy('creator.name', $sortDirection);
            } else{
                $query->orderBy($sortColumn, $sortDirection);
            }

            $paginatedData = $query->paginate($perPage, ['*'], 'page', $page);

            $data = EntityMiniExternalResource::collection($paginatedData);
            return $this->sendPaginationResponse($data, 'Entities retrieved successfully.', page: $page, perPage: $perPage);
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while retrieving entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEntityRequest $request)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Entities Create')) {
                return $this->sendPermissionDenied();
            }
            $requestData = $request->validated();
            $data = $this->entityService->store($requestData);
            return $this->sendDataResponse(EntityExternalResource::make($data), 'Entity created successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while storing entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Entities View')) {
                return $this->sendPermissionDenied();
            }
            $entity = Entity::where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();
            $data = new EntityExternalResource($entity);
            return $this->sendDataResponse($data, 'Entity fetched successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while fetching entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEntityRequest $request, $uuid)
    {
        try {

            $authUser = auth()->user();
            if ($authUser->cannot('Entities Update')) {
                return $this->sendPermissionDenied();
            }
            $relations = ['createdBy', 'updatedBy', 'country', 'state', 'city', 'entityHead', 'parent', 'users'];
            $requestData = $request->validated();
            $model = Entity::with($relations)->where('uuid', $uuid)->firstOrFail();
            $data = $this->entityService->update($model, $requestData);

            return $this->sendDataResponse(EntityExternalResource::make($data), 'Entity updated successfully');

        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while updating entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($uuid)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Entities Delete')) {
                return $this->sendPermissionDenied();
            }
            $entity = Entity::where('uuid', $uuid)->firstOrFail();
            $entity->delete();
            return $this->sendSuccessResponse('Success','Entity deleted successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while deleting entities.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }



}
