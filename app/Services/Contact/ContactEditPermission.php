<?php

namespace App\Services\Contact;

use App\Models\Contact;
use App\Models\Entity;
use App\Models\User;

class ContactEditPermission
{
    /**
     * Check if the authenticated user has permission to edit the given user.
     *
     * @param  User  $authUser  The authenticated user.
     * @param  User  $userToEdit  The user to be edited.
     * @return bool
     */
    public function canEditContact(User $authUser, Contact $contactToEdit, $entityId)
    {
        if ($authUser->hasPermissionTo('Contacts Edit Level 6', $entityId)) {
            return true; // Can edit any contact
        }

        if ($authUser->hasPermissionTo('Contacts Edit Level 5', $entityId)) {
            return true; // Can edit any contact
        }

        if ($authUser->hasPermissionTo('Contacts Edit Level 4', $entityId)) {
            // Check if any user in the contact has the same department_id as the logged-in user
            $contactUsers = $contactToEdit->users;
            foreach ($contactUsers as $user) {
                if ($user->department_id === $authUser->department_id) {
                    return true;
                }
            }
        }

        if ($authUser->hasPermissionTo('Contacts Edit Level 3', $entityId)) {
            // Check if the contact has users that belong to the logged-in user's children
            $authUserChildren = getUserAllChildrenIds($authUser->id, $entityId);
            $contactUsers = $contactToEdit->users;
            foreach ($contactUsers as $user) {
                if (in_array($user->id, $authUserChildren)) {
                    return true;
                }
            }
        }

        if ($authUser->hasPermissionTo('Contacts Edit Level 2', $entityId)) {
            // Check if the contact has users that are the logged-in user's direct children
            $authUserDirectChildren = getUserDirectChildrenIds($authUser->id, $entityId);
            $contactUsers = $contactToEdit->users;
            foreach ($contactUsers as $user) {
                if (in_array($user->id, $authUserDirectChildren)) {
                    return true;
                }
            }
        }

        if ($authUser->hasPermissionTo('Contacts Edit Level 1', $entityId)) {
            // Check if the logged-in user is assigned to the contact
            $contactUsers = $contactToEdit->users;
            if ($contactUsers->contains($authUser)) {
                return true;
            }
        }

        return false;
    }
}
