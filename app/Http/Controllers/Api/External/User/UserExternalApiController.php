<?php

namespace App\Http\Controllers\Api\External\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\External\User\UserExternalResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

// Traits
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;

// Service
use App\Services\User\UserService;
use App\Services\User\UserPermissionService;

// Requests
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\GetUserListRequest;
use App\Http\Requests\User\GetUserRequest;
use App\Http\Requests\User\DeleteUserRequest;
use App\Http\Requests\User\GetUserActivityLogRequest;
use App\Http\Requests\User\UpdateCredentialsRequest;

// Resource


// Models
use Spatie\Permission\Models\Role;
use App\Models\User;

class UserExternalApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;

    protected $userService;
    protected $permissionService;

    public function __construct(
        UserService $userService,
        UserPermissionService $permissionService
    ) {
        $this->userService = $userService;
        $this->permissionService = $permissionService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(GetUserListRequest $request)
    {
        try {
            $authUser = auth()->user();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->userService->getUsersQuery($authUser, $request, $entityId);

            $query->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(User::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });

            // Clone query before pagination for additionalData reuse

            $relations = [];

            $filters = $request->input('filters', []);
            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            $searchQuery = $request->input('searchTerm');
            $searchFields = ['name', 'first_name', 'last_name', 'email'];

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
                    return method_exists(User::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });

            $userPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $finalTotal = $userPaginated->total();
            $paginatedData = $userPaginated->getCollection();

            $users = UserExternalResource::collection($paginatedData);
            return $this->sendPaginationResponse($users, 'Users retrieved successfully.', page: $page, perPage: $perPage, totalRecords: $finalTotal);

        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        try {

            $validatedData = $request->validated();
            $authUser = auth()->user();
            $entityIds = getAuthorizedEntityIds($request, $authUser);

            if ($this->userService->canCreateUser($authUser, $validatedData, $entityIds)) {
                $data = $this->userService->store($validatedData);

                return $this->sendDataResponse(UserExternalResource::make($data), message: 'User Created Successfully', status: Response::HTTP_CREATED);
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(GetUserRequest $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $query = $this->userService->getUsersQuery($authUser, $request, $entityId);

            $user = $query->where('uuid', $uuid)->when($request->with, function ($q, $with) {
                return $q->with($with);
            })->firstOrFail();

            $data = new UserExternalResource($user);
            return $this->sendDataResponse($data, 'User fetched successfully');
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, $uuid)
    {
        try {

            $authUser = auth()->user();

            $validatedData = $request->validated();
            $relations = ['createdBy', 'updatedBy', 'country', 'state', 'city', 'entities', 'parent'];

            $model = User::where('uuid', $uuid)->firstOrFail();

            $entityIds = getAuthorizedEntityIds($request, $authUser);

            if ($this->userService->canEditUser($authUser, $validatedData, $entityIds)) {
                $data = $this->userService->update($model, $validatedData);

                return $this->sendDataResponse(UserExternalResource::make($model), 'User updated successfully');
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeleteUserRequest $request, string $uuid)
    {
        try {

            $authUser = auth()->user();
            $entityId = getAuthorizedEntityId($request, $authUser);
            $UserToDelete = User::where('uuid', $uuid)->firstOrFail();

            if ($this->userService->canDeleteUser($authUser, $UserToDelete, $entityId)) {
                $UserToDelete->delete();
                return $this->sendSuccessResponse('Success','User deleted successfully');
            }
            return $this->sendPermissionDenied(title: trans('errors.Unauthorized'), message: trans('errors.You are not authorized to delete this user'));

        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getUserActivityLogs(GetUserActivityLogRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $entityId = getAuthorizedEntityId($request, $authUser);

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = $this->userService->getUsersQuery($authUser, $request, $entityId);
            $listing = $query->where('uuid', $data['uuid'])->first();

            if (empty($listing)) {
                return $this->sendPermissionDenied();
            }

            $logsQuery = $this->userService->getActivityLogsQuery($authUser, $listing->id, $entityId);

            $logs = $logsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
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
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($logs);
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function updateCredentails(UpdateCredentialsRequest $request)
    {

        try {
            $validatedData = $request->validated();
            $authUser = auth()->user();

            $entityId = getAuthorizedEntityId($request, $authUser);

            $password = Hash::make($validatedData['password']);
            $user = User::where('uuid', $validatedData['uuid'])->first();
            // Check User access
            if (!$user) {
                return $this->sendPermissionDenied('User not found or access denied.');
            }
            if (!Hash::check($request->current_password, $user->password)) {
                return $this->sendPreConditionFailResponse(message: 'Current password is incorrect');
            }
            if(!$this->permissionService->canUpdateCredentials($authUser, $entityId, $user)){
                return $this->sendPermissionDenied();
            }

            // $user->tokens()->delete();
            $user->update(['password' => $password]);

            return $this->sendSuccessResponse('Success','User`s credentials update successfully');
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
