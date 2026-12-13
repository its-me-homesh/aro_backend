<?php

namespace App\Services\Lead;

use App\Models\Lead;
use App\Models\Entity;
use App\Models\User;

class LeadPreferencesPermission
{
    /**
     * Check if the authenticated user has permission to edit the given user.
     *
     * @param  User  $authUser  The authenticated user.
     * @param  User  $userToEdit  The user to be edited.
     * @return bool
     */

    
//    public function canEditLead(User $authUser, Lead $leadToEdit, $entityId)
//    {
//
//        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Edit All', $entityId)) {
//            return true;
//        } elseif ($authUser->hasPermissionTo('Leads Edit', $entityId)) {
//            $childrensIds = getUserChildrenIdsByID($authUser->id);
//            if (in_array($leadToEdit->user_id, $childrensIds)) {
//                return true;
//            }
//        }
//        return false;
//    }
}
