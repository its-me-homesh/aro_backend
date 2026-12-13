<?php

namespace App\Services\Project;

use App\Models\Lead;
use App\Models\Entity;
use App\Models\Project;
use App\Models\User;

class ProjectPermissionService
{
    /**
     * Check if the authenticated user has permission to edit the given user.
     *
     * @param  User  $authUser  The authenticated user.
     * @param  User  $userToEdit  The user to be edited.
     * @return bool
     */

    public function canCreate(User $authUser, $entityId)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Projects Create', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Projects Create', $entityId)) {
            return true;
        }
        return false;
    }
    public function canViewList(User $authUser, $entityId)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Projects List', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Projects List', $entityId)) {
            return true;
        }
        return false;
    }
    public function canView(User $authUser, $entityId)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Projects View', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Project List', $entityId)) {
            return true;
        }
        return false;
    }
    public function canUpdate(User $authUser, Project $model, $entityId)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Projects Edit', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Projects Edit', $entityId)) {
            return true;
//            $childrensIds = getUserChildrenIdsByID($authUser->id);
//            if (in_array($model->user_id, $childrensIds)) {
//                return true;
//            }
        }
        return false;
    }
    public function canDelete(User $authUser, Project $model, $entityId)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Projects Delete', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Projects Delete', $entityId)) {
            return true;
//            $childrensIds = getUserChildrenIdsByID($authUser->id);
//            if (in_array($model->user_id, $childrensIds)) {
//                return true;
//            }
        }
        return false;
    }

}
