<?php

namespace App\Services\Lead;

use App\Models\Lead;
use App\Models\Entity;
use Illuminate\Http\Request;

class LeadUpdateService
{
    protected $allChildrens = [];
    protected $directChildrens = [];
    protected $departmentUsers = [];

    public function applyFieldRestrictions(Request $request, Lead $lead, $entityId, array $fieldRestrictions)
    {
        try {

            $validatedData = $request->validated();

            if ($fieldRestrictions) {
                $this->allChildrens = getUserAllChildrenIds($request->user()->id, $entityId);
                $this->directChildrens = getUserDirectChildrenIds($request->user()->id, $entityId);
                $this->departmentUsers = getDepratmentUserIds($request->user()->department_id, $entityId);
            }



            foreach ($validatedData as $field => $value) {
                if (isset($fieldRestrictions[$field])) {
                    $basedOn = $fieldRestrictions[$field]['based_on'];
                    $restrictionLevel = intval(substr($fieldRestrictions[$field]['permission_level'], -1));

                    $allowUpdate = false;

                    if (strpos($basedOn, 'field:') === 0) {
                        $fieldName = substr($basedOn, strlen('field:'));
                        $fieldValue = $lead->$fieldName;

                        if ($fieldRestrictions[$field]['based_on_values']) {
                            $allowUpdate = !in_array($fieldValue, $fieldRestrictions[$field]['based_on_values']);
                        } else {


                            if ($restrictionLevel === 1) {
                                // Check if the field value matches the authenticated user's ID
                                $allowUpdate = $fieldValue === $request->user()->id;
                            } elseif ($restrictionLevel === 2) {
                                // Check if the field value is in the authenticated user's direct children
                                $allowUpdate = in_array($fieldValue, $this->directChildrens);
                            } elseif ($restrictionLevel === 3) {
                                // Check if the field value is in the authenticated user's all children
                                $allowUpdate = in_array($fieldValue, $this->allChildrens);
                            } elseif ($restrictionLevel === 4) {
                                // Check if the field value is in the authenticated user's all children
                                $allowUpdate = in_array($fieldValue, $this->departmentUsers);
                            }
                        }
                    } elseif (strpos($basedOn, 'relation:') === 0) {
                        $relationName = substr($basedOn, strlen('relation:'));
                        $relationValue = $validatedData[$field];

                        if ($restrictionLevel === 1) {
                            // Check if the relation exists for the authenticated user
                            $allowUpdate = $lead->{$relationName}()->where('user_id', $request->user()->id)->exists();
                        } elseif ($restrictionLevel === 2) {
                            // Check if the relation exists for the authenticated user's direct children
                            $allowUpdate = $lead->{$relationName}()->whereIn('user_id', $this->directChildrens)->exists();
                        } elseif ($restrictionLevel === 3) {
                            // Check if the relation exists for the authenticated user's all children
                            $allowUpdate = $lead->{$relationName}()->whereIn('user_id', $this->allChildrens)->exists();
                        } elseif ($restrictionLevel === 4) {
                            // Check if the relation exists for the authenticated user's department
                            $allowUpdate = $lead->{$relationName}()->whereIn('user_id', $this->departmentUsers)->exists();
                        } elseif ($restrictionLevel === 5) {
                            $allowUpdate = false;
                        }
                    }

                    if (!$allowUpdate) {
                        unset($validatedData[$field]);
                    }
                }
            }

            return $validatedData;
        } catch (\Exception $e) {
            return $validatedData;
        }
    }
}
