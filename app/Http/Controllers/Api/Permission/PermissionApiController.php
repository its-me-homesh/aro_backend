<?php

namespace App\Http\Controllers\Api\Permission;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

// Request
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Http\Requests\Permission\SyncPermissionsToAllEntitiesRequest;
use App\Http\Resources\Permission\PermissionResource;

// Trait
use App\Traits\FiltersTrait;

// Models 
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\Entity;

class PermissionApiController extends Controller
{
    use FiltersTrait;

    public function index(Request $request)
    {
        try {
            $group = $request->input('group', null);

            $authUser = auth()->user();
            if ($authUser->cannot('Permissions View')) {
                return $this->sendPermissionDenied();
            }
            $request->validate([
                'group' => 'nullable|string',
                'entity' => 'nullable|exists:entities,slug'
            ]);
            $permissionsQuery = Permission::query();
            // Retrieve permissions grouped by module

            $entityId = Entity::where('slug', $request->entity)->first()->id ?? 1;
            $permissions = $permissionsQuery->when($group, function ($q, $group) {
                $q->where('group', $group);
            })
                ->where(function ($q) use ($entityId) {
                    $q->where('entity_id', $entityId)->orWhereNull('entity_id');
                })
                ->orderBy('order')
                ->select('id', 'name', 'module', 'label', 'group', 'level', 'entity_id')
                ->where('status', 1)
                ->orderBy('name')
                ->get()
                ->groupBy('module')
                ->map(function ($group) {
                    return $group->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'label' => $permission->label,
                            'module' => $permission->module,
                            'group' => $permission->group,
                            'level' => $permission->level,
                            'entity_id' => $permission->entity_id
                        ];
                    });
                })
                ->toArray();
            return $this->sendDataResponse($permissions);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function getPermissionsByRole(Request $request)
    {
        try {
            $request->validate([
                'role_id' => 'required|exists:roles,id',
                'entity' => 'nullable|exists:entities,slug'
            ]);
            $authUser = auth()->user();
            
            $role = Role::where('id', $request->role_id)->firstOrFail();
            if ($role->name != "Super Admin" && !$request->entity) {
                return $this->sendPermissionDenied('Entity not found');
            }
            $entity = Entity::when($request->entity, function ($q) use ($request) {
                $q->where('slug', $request->entity);
            })->first();

            if ($role->name == "Super Admin") {
                $permissions = Permission::where('status', 1)
                    ->where(function ($query) use ($entity) {
                        $query->where('entity_id', $entity->id)
                            ->orWhereNull('entity_id');
                    })
                    ->get()->groupBy('group')
                    ->map(function ($group) {
                        return $group->map(function ($permission) {
                            return [
                                'id' => $permission->id,
                                'name' => $permission->name,
                                'label' => $permission->label,
                                'module' => $permission->module,
                                'level' => $permission->level,
                                'entity_id' => $permission->entity_id,
                            ];
                        });
                    })
                    ->toArray();
                return $this->sendDataResponse($permissions);
            }

            $permissions = $role->permissions()
                ->where(function ($query) use ($entity) {
                    $query->where('entity_id', $entity->id)
                        ->orWhereNull('entity_id');
                })
                ->get()
                ->groupBy('group')
                ->map(function ($group) {
                    return $group->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'label' => $permission->label,
                            'module' => $permission->module,
                            'level' => $permission->level,
                            'entity_id' => $permission->entity_id,
                        ];
                    });
                })
                ->toArray();
            return $this->sendDataResponse($permissions);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function assignPermission(Request $request)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
            'permission' => 'nullable',
            'module' => 'required',
            'label' => 'required',
            'group' => 'nullable|string',
            'entity' => 'required|exists:entities,slug',
            'revoke' => 'nullable|boolean'
        ]);

        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Roles Edit')) {
                return $this->sendPermissionDenied();
            }
            $superAdmin = $authUser->hasRole('Super Admin');
            $role = Role::where('id', $request->role_id)->firstOrFail();

            $entityId = Entity::where('slug', $request->entity)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('user_id', auth()->id());
                });
            })->first()->id ?? 2;

            if ($request->group == "Interface") {
                $permission = Permission::where('name', $request->permission)->where('entity_id', $entityId)->first();

                if (empty($permission)) {
                    $permission = Permission::where('name', $request->permission)->firstOrFail();
                }
                if ($request->revoke) {
                    $role->revokePermissionTo($permission);
                    return $this->sendSuccessResponse();
                } else {
                    $role->givePermissionTo($permission);
                    return $this->sendSuccessResponse();
                }
            } else {
                $revokePermissions = Permission::where('module', $request->module)->where('entity_id', $entityId)
                    ->where('label', $request->label)
                    ->get();
                $role->revokePermissionTo($revokePermissions);
                if ($request->permission && $request->permission != "Disable") {
                    $permission = Permission::where('name', $request->permission)->where('entity_id', $entityId)->firstOrFail();
                    $role->givePermissionTo($permission);
                }
                return $this->sendSuccessResponse();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StorePermissionRequest $request)
    {
        try {
            $data = $request->validated();
            $entity = Entity::where('slug', $data['entity'])->first();
            if (empty($entity)) {
                return $this->sendException('Entity not found', status: Response::HTTP_NOT_FOUND);
            }
            $authUser = auth()->user();
            if (!$authUser->hasPermissionTo('Permissions Create', $entity->id)) {
                return $this->sendPermissionDenied();
            }
            $data['entity_id'] = $entity->id;
            $data['guard_name'] = 'web';
            $data['slug'] = Str::slug($data['name']);
            $permission = Permission::create($data);
            $data = PermissionResource::make($permission);
            return $this->sendDataResponse($data, 'Permission Created successfully', status: Response::HTTP_CREATED);

            //return $this->sendSuccessResponse();
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(StorePermissionRequest $request, $id)
    {
        try {
            $data = $request->validated();
            $authUser = auth()->user();
            if ($authUser->cannot('Permissions Edit')) {
                return $this->sendPermissionDenied();
            }
            $data['slug'] = Str::slug($data['name']);
            $permission = Permission::findOrFail($id);
            $permission->update($data);
            $data = PermissionResource::make($permission);
            return $this->sendDataResponse($data, 'Permission updated successfully', status: Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function show($id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Permissions View')) {
                return $this->sendPermissionDenied();
            }
            $permission = Permission::findOrFail($id);
            return $this->sendDataResponse(new PermissionResource($permission));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($id)
    {
        try {
            $authUser = auth()->user();
            if ($authUser->cannot('Permissions Delete')) {
                return $this->sendPermissionDenied();
            }
            $permission = Permission::with([])->findOrFail($id);

            $permission->delete();
            return $this->sendSuccessResponse();
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while delete permissions.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getLine(), $exception->getFile());
        }
    }

    // PermissionTemplateService ->getDefaultPermissions
    public function syncPermissionsToAllEntities(SyncPermissionsToAllEntitiesRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();
            /*
            $role = Role::where('id', $request->role_id)->firstOrFail();
            if ($role->name != "Super Admin" && !$request->entity) {
                return $this->sendPermissionDenied('Entity not found');
            }
            $entity = Entity::when($request->entity, function ($q) use ($request) {
                $q->where('slug', $request->entity);
            })->first();

            $permissions = $role->permissions()
                ->where(function ($query) use ($entity) {
                    $query->where('entity_id', $entity->id)
                        ->orWhereNull('entity_id');
                })->get();
            
            $entities = Entity::where('id', '!=', $entity->id)->get();

            foreach($entities as $entity) {
                foreach ($permissions as $permission) {
                    $entityPermission = Permission::where(['name' => $permission->name, 'module' => $permission->module, 'label' => $permission->label, 'group' => $permission->group, 'entity_id' => $entity->id, 'guard_name' => 'web'])->first();
                    if (empty($entityPermission)) {
                        $entityPermission = Permission::create(['name' => $permission->name, 'module' => $permission->module, 'label' => $permission->label, 'group' => $permission->group, 'entity_id' => $entity->id, 'guard_name' => 'web']);
                    }
                    if ($permission->group == "Interface") {
                        if ($role->hasPermissionTo($permission)) {
                            $role->givePermissionTo($entityPermission);
                        } else {
                            $role->revokePermissionTo($entityPermission); 
                        }
                    }
                }
            }
            */
            $sourceEntity = Entity::where('slug', $request->entity)->firstOrFail();

            $role = Role::findOrFail($request->role_id);

            // 1. All Interface permissions in the source entity
            $sourcePermissions = Permission::where('entity_id', $sourceEntity->id)
                ->where('group', 'Interface')
                ->get();

            // 2. Names of permissions the role *has* in the source entity
            $rolePermissionNames = $role->permissions()
                ->where('entity_id', $sourceEntity->id)
                ->where('group', 'Interface')
                ->pluck('name')
                ->toArray();

            // 3. All other entities
            $targetEntities = Entity::where('id', '!=', $sourceEntity->id)->get();

            foreach ($targetEntities as $targetEntity) {
                foreach ($sourcePermissions as $srcPerm) {
                    // Find or create the equivalent permission for this target entity
                    $targetPermission = Permission::firstOrCreate([
                        'name' => $srcPerm->name,
                        'module' => $srcPerm->module,
                        'label' => $srcPerm->label,
                        'group' => $srcPerm->group,
                        'entity_id' => $targetEntity->id,
                        'guard_name' => 'web',
                    ]);

                    if (in_array($srcPerm->name, $rolePermissionNames)) {
                        // Role has the permission in the source entity → give it in target
                        $role->givePermissionTo($targetPermission);
                    } else {
                        // Role does not have the permission in source → revoke it in target
                        $role->revokePermissionTo($targetPermission);
                    }
                }
            }

            return $this->sendSuccessResponse('Success','Permissions synced successfully');
        } catch (HttpException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    // $groupInterface = $entity->permissions->where('group', 'Interface');
    // $groupOther = $entity->permissions->where('group', '!=', 'Interface');
}
