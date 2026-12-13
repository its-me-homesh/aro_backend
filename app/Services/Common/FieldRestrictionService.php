<?php

namespace App\Services\Common;

use Illuminate\Http\Request;

class FieldRestrictionService
{
    protected $allChildrens = [];
    protected $directChildrens = [];
    protected $departmentUsers = [];

    public function applyFieldRestrictions(array $validatedData, $model, Request $request, $fieldRestrictions, $entityId): array
    {
        foreach ($validatedData as $field => $value) {
            if (isset($fieldRestrictions[$field])) {
                $basedOn = $fieldRestrictions[$field]['based_on'];
                $restrictionLevel = intval(substr($fieldRestrictions[$field]['permission_level'], -1));

                // Only load children or department users if required by the restriction level
                $allowUpdate = $this->determinePermission($model, $fieldRestrictions[$field], $restrictionLevel, $basedOn, $request, $entityId);

                if (!$allowUpdate) {
                    unset($validatedData[$field]);
                }
            }
        }

        return $validatedData;
    }

    protected function determinePermission($model, $restriction, $restrictionLevel, $basedOn, Request $request, $entityId)
    {
        $allowUpdate = false;

        if (strpos($basedOn, 'field:') === 0) {
            $fieldName = substr($basedOn, strlen('field:'));
            $fieldValue = $model->$fieldName;

            if ($restriction['based_on_values']) {
                $allowUpdate = !in_array($fieldValue, $restriction['based_on_values']);
            } else {
                $allowUpdate = $this->checkFieldValuePermissions($restrictionLevel, $fieldValue, $request, $entityId);
            }
        } elseif (strpos($basedOn, 'relation:') === 0) {
            $relationName = substr($basedOn, strlen('relation:'));
            $allowUpdate = $this->checkRelationPermissions($restrictionLevel, $model, $relationName, $request, $entityId);
        }

        return $allowUpdate;
    }

    protected function checkFieldValuePermissions($restrictionLevel, $fieldValue, Request $request, $entityId)
    {
        // Fetch children based on the restriction level
        if ($restrictionLevel === 1) {
            return $fieldValue === $request->user()->id;
        } elseif ($restrictionLevel === 2) {
            if (empty($this->directChildrens)) {
                $this->directChildrens = getUserDirectChildrenIds($request->user()->id, $entityId);
            }
            return in_array($fieldValue, $this->directChildrens);
        } elseif ($restrictionLevel === 3) {
            if (empty($this->allChildrens)) {
                $this->allChildrens = getUserAllChildrenIds($request->user()->id, $entityId);
            }
            return in_array($fieldValue, $this->allChildrens);
        } elseif ($restrictionLevel === 4) {
            if (empty($this->departmentUsers)) {
                $this->departmentUsers = getDepratmentUserIds($request->user()->department_id, $entityId);
            }
            return in_array($fieldValue, $this->departmentUsers);
        }

        return false;
    }

    protected function checkRelationPermissions($restrictionLevel, $model, $relationName, Request $request, $entityId)
    {
        // Fetch children based on the restriction level
        if ($restrictionLevel === 1) {
            return $model->{$relationName}()->where('user_id', $request->user()->id)->exists();
        } elseif ($restrictionLevel === 2) {
            if (empty($this->directChildrens)) {
                $this->directChildrens = getUserDirectChildrenIds($request->user()->id, $entityId);
            }
            return $model->{$relationName}()->whereIn('user_id', $this->directChildrens)->exists();
        } elseif ($restrictionLevel === 3) {
            if (empty($this->allChildrens)) {
                $this->allChildrens = getUserAllChildrenIds($request->user()->id, $entityId);
            }
            return $model->{$relationName}()->whereIn('user_id', $this->allChildrens)->exists();
        } elseif ($restrictionLevel === 4) {
            if (empty($this->departmentUsers)) {
                $this->departmentUsers = getDepratmentUserIds($request->user()->department_id, $entityId);
            }
            return $model->{$relationName}()->whereIn('user_id', $this->departmentUsers)->exists();
        }

        return false;
    }
}
