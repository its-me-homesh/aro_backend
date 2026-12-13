<?php

namespace App\Services\Developer;

use App\Traits\FilesTrait;

// Models
use Spatie\Activitylog\Models\Activity;
use App\Models\User;
use App\Models\Developer;

use Exception;

class DeveloperService
{
    use FilesTrait;

    public function getDevelopersQuery(User $authUser, $request)
    {
        if ($authUser->hasRole('Super Admin')) {
            $query = Developer::query();
        } elseif ($authUser->hasPermissionTo('Developers List')) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            $query = Developer::whereIn('created_by_id', $childrensIds);
        } else {
            $query = Developer::where('id', 0);
        }
        $query = $query->select('developers.*')->when($request['with'] ?? null, function ($query, $with) {
            // Filter the relations that exist in the Listing model
            $validRelations = collect($with)->filter(function ($relation) {
                return method_exists(Developer::class, $relation); // Check if the relation exists on the model
            })->toArray();

            // Load only valid relations
            return $query->with($validRelations);
        });
        return $query;
    }
    public function update($model, $requestData)
    {
        try {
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
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to . {$message} (Line: {$line}, File: {$file})");
        }
    }
    
    public function getActivityLogsQuery($developerId)
    {
        $query = Activity::where('subject_id', $developerId)->where('subject_type', 'App\Models\Developer');
        return $query;
    }
}
