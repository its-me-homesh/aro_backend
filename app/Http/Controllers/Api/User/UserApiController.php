<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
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
use App\Http\Requests\User\UpdateColumn;

// Resource
use App\Http\Resources\User\UserResource;

// Models
use Spatie\Permission\Models\Role;
use App\Models\User;
use Dom\Entity;

class UserApiController extends Controller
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
            
            $query->select('users.*')->when($request->with, function ($q, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(User::class, $relation);
                })->toArray();
                return $q->with($validRelations);
            });
            
            // Clone query before pagination for additionalData reuse
            
            $relations = [
                'roles' => 'id',
            ];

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
            if ($sortColumn === 'updated_by' || $sortColumn === 'updatedBy') {
                $query->leftJoin('users as updater', 'users.updated_by_id', '=', 'updater.id')
                      ->orderBy('updater.name', $sortDirection);
            } elseif ($sortColumn === 'created_by' || $sortColumn === 'createdBy') {
                $query->leftJoin('users as creator', 'users.created_by_id', '=', 'creator.id')
                      ->orderBy('creator.name', $sortDirection);
            } elseif ($sortColumn === 'role') {
                $query->leftJoin('model_has_roles', function ($join) {
                    $join->on('users.id', '=', 'model_has_roles.model_id')
                         ->where('model_has_roles.model_type', '=', \App\Models\User::class);
                })->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
                  ->orderBy('roles.name', $sortDirection);
            } else {
                $query->orderBy($sortColumn, $sortDirection);
            }
            $query->when($request->with, function ($query, $with) {
                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(User::class, $relation);
                })->toArray();
                return $query->with($validRelations);
            });
 
            $userPaginated = $query->paginate($perPage, ['*'], 'page', $page);
            $finalTotal = $userPaginated->total();
            $paginatedData = $userPaginated->getCollection();

            $users = UserResource::collection($paginatedData);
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

            if ($this->permissionService->canCreate($authUser, $entityIds,  $validatedData)) {
                $data = $this->userService->store($validatedData);
           
                return $this->sendDataResponse(UserResource::make($data), message: 'User Created Successfully', status: Response::HTTP_CREATED);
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
            $data = new UserResource($user);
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

            if ($this->permissionService->canEdit($authUser, $validatedData, $entityIds)) {
                $data = $this->userService->update($model, $validatedData);

                return $this->sendDataResponse(UserResource::make($model), 'User updated successfully');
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

            if ($this->permissionService->canDelete($authUser, $UserToDelete, $entityId)) {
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
            
            $user = $query->where('uuid', $data['uuid'])->first();
            
            if (empty($user)) {
                return $this->sendPermissionDenied();
            }

            // Check permission to note
            if (!$this->permissionService->canGetActivityLog($authUser, $entityId, $user)) {
                return $this->sendPermissionDenied();
            }

            $logsQuery = $this->userService->getActivityLogsQuery($authUser, $entityId, $user->id);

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

            // Only apply current password and permission check for non-Super Admins
            if (!$authUser->hasRole('Super Admin')) {
                if (!Hash::check($request->current_password, $user->password)) {
                    return $this->sendPreConditionFailResponse(message: 'Current password is incorrect');
                }
                $user->update(['password' => $password]);
                return $this->sendSuccessResponse('Success','User`s credentials update successfully');
            }else{
                
                if ($this->permissionService->canUpdateCredentials($authUser, $entityId, $user)) {
                    $user->update(['password' => $password]);
                    return $this->sendSuccessResponse('Success','User`s credentials update successfully');
                }else{
                    return $this->sendPermissionDenied();
                }
                
            }


            // $user->tokens()->delete();
            
            
            
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getUserActionActivityLogs(Request $request)
    {
        try {
            $authUser = auth()->user();
            
            $entityId = getAuthorizedEntityId($request, $authUser);

            $data = $request->validate([
                'uuid' => 'required|exists:users,uuid',
                'created_at' => 'nullable|date_format:Y-m-d'
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);

            $query = $this->userService->getUsersQuery($authUser, $request, $entityId);
            $user = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($user)) {
                return $this->sendPermissionDenied();
            }

            $logsQuery = $this->userService->getActionActivityLogsQuery($user, $entityId, $user->id);

            $logs = $logsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where(function ($q) use ($term) {
                        $q->where('properties', 'like', "%$term%")->orWhere('description', 'like', "%$term%");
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
    public function updateColumn(UpdateColumn $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            $validatedData = $request->validated();
            $model = User::where('uuid', $uuid)->firstOrFail();

            $entityIds = getAuthorizedEntityIds($request, $authUser);

            if ($this->permissionService->canEdit($authUser, $validatedData, $entityIds)) {
                $model->update([$validatedData['column'] => $validatedData['value']] ?? null);
                return $this->sendDataResponse(UserResource::make($model), 'User updated successfully');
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
}
