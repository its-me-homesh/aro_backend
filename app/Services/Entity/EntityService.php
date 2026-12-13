<?php

namespace App\Services\Entity;

use App\Models\ImportLog;
use Spatie\Activitylog\Models\Activity;

use App\Models\Entity;
use App\Models\User;
use App\Traits\FilesTrait;
use Exception;

class EntityService
{
    use FilesTrait;

    public function getEntitiesQuery(User $authUser, $request)
    {
        if ($authUser->hasRole('Super Admin')) {
            $query = Entity::query();
        } elseif ($authUser->hasPermissionTo('Entities List')) {
            $entityIds = $authUser->entities()->pluck('id')->toArray();
            $query = Entity::whereIn('id', $entityIds);
        } else {
            $query = Entity::where('id', 0);
        }
        $query = $query->select('entities.*')->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Entity::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }

    public function getAdvancedFilteredQuery()
    {
        try {
        } catch (Exception $e) {
        }
    }
    public function store($requestData)
    {
        try {
            if (isset($requestData['head_user_id']) && User::where('uuid', $requestData['head_user_id'])->exists()) {
                $user = User::where('uuid', $requestData['head_user_id'])->first();
                $requestData['head_user_id'] = $user->id;
            }

            $data = Entity::create($requestData);
            return $data;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to create entity.$message");
        }
    }

    public function update($model, $requestData)
    {
        try {
            if (isset($requestData['parent_id']) && Entity::where('uuid', $requestData['parent_id'])->exists()) {
                $parent = Entity::where('uuid', $requestData['parent_id'])->first();
                $requestData['parent_id'] = $parent->id;
            }
            if (isset($requestData['head_user_id']) && User::where('uuid', $requestData['head_user_id'])->exists()) {
                $user = User::where('uuid', $requestData['head_user_id'])->first();
                $requestData['head_user_id'] = $user->id;
            }
            if (isset($requestData['file'])) {
                $file = $requestData['file'];
                $path = 'upload/entity';
                $filename = $file->getClientOriginalName() . uniqid();
                $data = $this->saveImageWithVersions($file, $path, $filename, entitySlug: 'default', thumbnail: true, watermark: null, watermarkPosition: null);
                $requestData['logo_path']= $data['files'];
            }

            $model->update($requestData);
            return $model;
        } catch (Exception $e) {
            $message = $e->getMessage();
            throw new \RuntimeException("Unable to update entity.$message");
        }
    }

    public function getActivityLogsQuery(User $authUser, $entityId)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Entity View')) {
            return Activity::where('subject_id', $entityId)->where('subject_type', 'App\Models\Entity');
        } else {
            // Show nothing
            return Activity::where('id', 0);
        }
    }

    public function getImportLogsQuery(User $authUser, $entityId)
    {
        return ImportLog::where('entity_id', $entityId);
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Entity View')) {
            return ImportLog::where('entity_id', $entityId);
        } else {
            // Show nothing
            return ImportLog::where('id', 0);
        }
    }
}
