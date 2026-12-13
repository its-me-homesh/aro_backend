<?php

namespace App\Services\Contact;

use App\Models\Contact;
use App\Models\User;

class ContactCreatePermission
{
    /**
     * Check if the authenticated user has permission to create a new Contact.
     *
     * @param User $authUser The authenticated user.
     * @param array $newUserData The data for the new user to be created.
     * @return bool
     */
    public function canCreateContact(User $authUser, array $newContactData, $entityId)
    {
        $authUserCreateLevel = $authUser->userCreateLevel;

        if ($authUser->hasPermissionTo('Contacts Create Level 6', $entityId)) {
            return true; // Can create a contact under any user
        }
        if ($authUser->hasPermissionTo('Contacts Create Level 5', $entityId)) {
            return true; // Can create a contact under any user
        }

        if ($authUser->hasPermissionTo('Contacts Create Level 4', $entityId)) {
            $user = User::where('uuid', $newContactData['users'])->first();
            if ($authUser->department_id == $user->department_id) {
                return true;
            }
        }
        if ($authUser->hasPermissionTo('Contacts Create Level 3', $entityId)) {
            $user = User::where('uuid', $newContactData['users'])->first();
            $allChildrens = getUserAllChildrenIds($authUser->id, $entityId);
            if (in_array($user->id, $allChildrens)) {
                return true;
            }
        }
        if ($authUser->hasPermissionTo('Contacts Create Level 2', $entityId)) {
            $user = User::where('uuid', $newContactData['users'])->first();
            $directChildrens = getUserDirectChildrenIds($authUser->id, $entityId);
            if (in_array($user->id, $directChildrens)) {
                return true;
            }
        }

        if ($authUser->hasPermissionTo('Contacts Create Level 1', $entityId)) {
            if (in_array($authUser->uuid, $newContactData['users'])) {
                return true;
            }
        }
        return false;
    }
}
