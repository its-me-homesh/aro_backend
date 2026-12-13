<?php

namespace App\Services\Lead;

use App\Models\Lead;
use App\Models\Entity;
use App\Models\User;
use AWS\CRT\HTTP\Request;

class LeadListPermission
{
    /**
     * Get the leads based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getLeadsQuery(User $authUser, $entityId)
    {
        if ($authUser->hasPermissionTo('Leads List Level 6', $entityId)) {
            // Show all leads
            return Lead::where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Leads List Level 5', $entityId)) {
            // Show all leads
            return Lead::where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Leads List Level 4', $entityId)) {
            // Show the leads of its department
            return Lead::where('entity_id', $entityId)->whereHas('user', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Leads List Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Lead::where('entity_id', $entityId)->whereHas('user', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Leads List Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Lead::where('entity_id', $entityId)->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Leads List Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return Lead::where('entity_id', $entityId)->whereHas('users', function ($q) use ($authUser) {
                $q->where('id', $authUser->id);
            });
        } else {
            // Show nothing
            return Lead::query()->where('id', 0);
        }
    }
}
