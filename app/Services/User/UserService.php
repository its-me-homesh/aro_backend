<?php

namespace App\Services\User;

use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use App\Traits\FilesTrait;

// Models
use Spatie\Activitylog\Models\Activity;
use App\Models\City;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Language;
use App\Models\User;

use Exception;


class UserService
{
    use FilesTrait;

    public function getUsersQuery(User $authUser, $request, $entityId)
    {
        try {
            if ($authUser->hasRole('Super Admin')) {
               
                $query = User::when($entityId, function ($q) use ($entityId){
                    $q->whereHas('entities', function ($q) use ($entityId) {
                        $q->where('entities.id', $entityId);
                    });
                });
            } elseif ($authUser->hasPermissionTo('Users List All', $entityId)) {
                $query =  User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId);
                });
            } elseif ($authUser->hasPermissionTo('Users List', $entityId)) {
                $childrensIds = getUserChildrenIdsByID($authUser->id);
                $query =  User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId);
                })->where(function ($q) use ($childrensIds, $request) {
                    $q->orWhere('created_by_id', $childrensIds);
                });
            } else {
                $query = User::where('id', $authUser->id);
            }
            $query = $query->when($request['with'] ?? null, function ($query, $with) {

                $validRelations = collect($with)->filter(function ($relation) {
                    return method_exists(User::class, $relation);
                })->toArray();

                // Load only valid relations
                return $query->with($validRelations);
            });
            return $query;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function store($requestData)
    {
        try {
            if (isset($requestData['parent_id']) && User::where('id', $requestData['parent_id'])->exists()) {
                $parent = User::where('id', $requestData['parent_id'])->first();
                $requestData['parent_id'] = $parent->id;
            }
            if(isset($requestData['password'])){
                $requestData['password'] = Hash::make($requestData['password']);
            }
            $model = User::create($requestData);
            $model->syncRoles($requestData['roles']);
            if (isset($requestData['entities'])) {
                $model->entities()->sync($requestData['entities']);
            }
            if (isset($requestData['languages'])) {
                $model->languages()->sync($requestData['languages']);
            }

            
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function update($model, $requestData)
    {
        try {

            if (isset($requestData['parent_id']) && User::where('id', $requestData['parent_id'])->exists()) {
                $parent = User::where('id', $requestData['parent_id'])->first();
                $requestData['parent_id'] = $parent->id;
            }
            if(isset($requestData['password'])){
                $requestData['password'] = Hash::make($requestData['password']);
            }
            if (isset($requestData['file'])) {
                $file = $requestData['file'];
                $path = 'upload/uses';
                $filename = $file->getClientOriginalName() . uniqid();
                $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: 'default', thumbnail: true, watermark: null, watermarkPosition: null);
                $requestData['image_path'] = $data['files'];
            }
            $model->update($requestData);

            $model->syncRoles($requestData['roles']);
            if (isset($requestData['entities'])) {
                $model->entities()->sync($requestData['entities']);
            }
            if (isset($requestData['languages'])) {
                $model->languages()->sync($requestData['languages']);
            }
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }
    public function getActivityLogsQuery(User $authUser, $entityId, $userId)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Users Activity Logs All', $entityId)) {
            return Activity::where('subject_id', $userId)->where('subject_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Users Activity Logs', $entityId)) {
            $userIds = getUserChildrenIdsByID($authUser->id);
            return Activity::where('subject_id', $userId)
                ->where('subject_type', 'App\Models\User')
                // ->whereIn('causer_id', $userIds)
                ->where('causer_type', 'App\Models\User');
        } else {
            // Show nothing
            return Activity::where('id', 0);
        }
    }

    public function getActionActivityLogsQuery(User $authUser, $entityId, $userId)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Users View All', $entityId)) {
            return Activity::where('causer_id', $userId)->where('subject_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Users View', $entityId)) {
            $userIds = getUserDirectChildrenIds($userId);
            return Activity::whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');

        } else {
            return Activity::where('id', 0);
        }
    }
}
