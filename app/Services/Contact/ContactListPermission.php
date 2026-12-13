<?php

namespace App\Services\Contact;

use App\Models\Contact;
use App\Models\Entity;
use App\Models\User;
use AWS\CRT\HTTP\Request;

class ContactListPermission
{
    /**
     * Get the contacts based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getContactsQuery(User $authUser, $entityId)
    {
        if ($authUser->hasPermissionTo('Contacts List Level 6', $entityId)) {
            // Show all contacts
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts List Level 5', $entityId)) {
            // Show all contacts
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts List Level 4', $entityId)) {
            // Show the contacts of its department
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Contacts List Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Contacts List Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Contacts List Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($authUser) {
                $q->where('id', $authUser->id);
            });
        } else {
            // Show nothing
            return Contact::query()->where('id', 0);
        }
    }
}
