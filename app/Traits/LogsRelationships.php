<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

trait LogsRelationships
{
    public function tapActivity(Activity $activity, string $eventName)
    {
        $changes = $activity->changes()->toArray();
        $booleanAttributes = $this->getBooleanAttributes();
        $oldRelations = [];

        foreach (['attributes', 'old'] as $key) {

            if (isset($changes[$key])) {
                foreach ($changes[$key] as $attribute => $value) {

                    if (in_array($attribute, $booleanAttributes) && ($value == 0 || $value == 1)) {
                        $changes[$key][$attribute] = $value == 1 ? 'true' : 'false';
                    }
                }
                foreach ($this->getLogRelations() as $foreignKey => $relationInfo) {
                    if (array_key_exists($foreignKey, $changes[$key])) {
                        $relationId = $changes[$key][$foreignKey]; // state_id
                        $relation = $relationInfo['relation']; // state
                        $column = $relationInfo['column']; // name
                        $relatedModel = $this->{$relation}()->getRelated(); //state
                        $relationValue = $relatedModel->find($relationId)->{$column} ?? null;
                        $changes[$key][$relation] = $relationValue;
                        unset($changes[$key][$foreignKey]);
                    }
                }
            }
        }
        $activity->properties = $changes;
    }
    protected function getLogRelations()
    {
        return $this->logRelations ?? [];
    }
    protected function getBooleanAttributes()
    {
        return $this->logBooleans ?? [];
    }
    public function logManyToManyChanges($model, $relationName, $relationModel, $newData, $logMessage = 'Updated', $columnName = 'id')
    {
        // Get the existing related data
        $existingData = $model->$relationName()->pluck($columnName)->toArray();

        $newItems = $relationModel::whereIn('id', $newData)->pluck($columnName)->toArray();

        // Sort arrays for accurate comparison
        sort($existingData);
        sort($newItems);
        // Check if there are any changes
        if ($existingData !== $newItems) {
            $log = activity()
                ->performedOn($model)
                ->withProperties([
                    'old' => $existingData,
                    'attributes' => $newItems
                ])
                ->log($logMessage . ' ' . ucfirst($relationName));
            // Sync the new data
            $model->$relationName()->sync($newData);
        } else {
            // If no change, skip syncing
            $model->$relationName()->syncWithoutDetaching($newData);
        }
    }
    public function logManyToManyMediaChanges($model, $relationType, $relationModel, $newData, $logMessage = 'Updated', $columnName = 'id', $operate = 'add')
    {
        // Determine the correct relation method dynamically
        $relationMethod = $relationType === 'gallery' ? 'gallery' : ($relationType === 'floorPlans' ? 'floorPlans' : null);

        if (!$relationMethod || !method_exists($model, $relationMethod)) {
            Log::error("Invalid media relation type: {$relationType}");
            return;
        }

        // Fetch existing media filtered by type
        $existingData = $model->$relationMethod()
            ->select("media.full_path", "media.id")
            ->pluck("media.full_path", "media.id")
            ->toArray();


        if ($operate == "add") {
            // Merge existing data with new media IDs
            $mergedIds = array_unique(array_merge(array_keys($existingData), $newData));


            ksort($existingData);

            // Fetch only media items matching the merged IDs and type
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->whereHas('type', function ($query) use ($relationType) {
                    $query->where('name', $relationType === 'gallery' ? 'Image' : 'Floor Plan');
                })
                ->pluck("full_path", "id")
                ->toArray();

            ksort($newItems);


            if ($existingData !== $newItems) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($newItems),
                    ])
                    ->log($logMessage . ' ' . ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', $relationType)));
            }
        } else {
            // Get IDs of media that should remain after removal
            $mergedIds = array_keys(array_diff_key($existingData, array_flip($newData)));


            // Fetch the remaining media items
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->whereHas('type', function ($query) use ($relationType) {
                    $query->where('name', $relationType === 'gallery' ? 'Image' : 'Floor Plan');
                })
                ->pluck("full_path", "id")
                ->toArray();

            // Merge existing data with new items and set missing ones to null
            $resultMedia = $existingData;

            foreach ($resultMedia as $id => $path) {
                if (!isset($newItems[$id])) {
                    $resultMedia[$id] = null; // Mark as removed
                }
            }

            if ($existingData !== $resultMedia) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($resultMedia),
                    ])
                    ->log($logMessage . ' ' . ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', $relationType)));
            }
        }
    }
    public function logMediaUpdate($model, $authUser, array $oldValues, array $newValues, string $messagePrefix = 'Updated')
    {
        // Only log if there's a real change
        if ($oldValues !== $newValues) {
            activity()
                ->performedOn($model)
                ->causedBy($authUser)
                ->withProperties([
                    'old' => $oldValues,
                    'attributes' => $newValues,
                ])
                ->log($messagePrefix);
        }
    }

    public function logManyToManyDocumentsChanges($model, $relationName, $relationModel, $newData, $logMessage = 'Updated', $columnName = 'id', $operate = 'add', $type = 'galleryMedia')
    {
        // Get the existing related media full paths
        $existingData = $model->$relationName()
            ->select("documents.full_path", "documents.id") // Explicitly select from media table
            ->pluck("documents.full_path", "documents.id")  // Prevent ambiguity
            ->toArray();

        if ($operate == "add") {
            // Add new data to existing data and remove duplicates
            $mergedIds = array_unique(array_merge(array_keys($existingData), $newData));

            ksort($existingData);

            // Get the new media full paths
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->pluck("full_path", "id") // No need for alias here, it's a direct query
                ->toArray();

            ksort($newItems);

            if ($existingData !== $newItems) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($newItems),
                    ])
                    ->log($logMessage . ' ' . ucfirst($relationName));
            }
        } else {
            // Remove data from existing data that is not in newData
            $mergedIds = array_keys(array_diff_key($existingData, array_flip($newData)));

            // Get the media items corresponding to the remaining IDs
            $newItems = $relationModel::whereIn("id", $mergedIds)
                ->pluck("full_path", "id")
                ->toArray();

            // Merge existing data with new items, and set missing items to null
            $resultMedia = $existingData;

            foreach ($resultMedia as $id => $path) {
                if (!isset($newItems[$id])) {
                    // Set to null if not found in newItems
                    $resultMedia[$id] = null;
                }
            }

            if ($existingData !== $resultMedia) {
                activity()
                    ->performedOn($model)
                    ->withProperties([
                        'old' => array_values($existingData),
                        'attributes' => array_values($resultMedia),
                    ])
                    ->log($logMessage . ' ' . ucfirst($relationName));
            }
        }
    }
}
