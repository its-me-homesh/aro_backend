<?php

namespace App\Services\Contact;

use App\Models\User;
use App\Models\Contact;

class ContactDeletePermission
{
    /**
     * Check if the authenticated user has permission to delete the given user.
     *
     * @param User $authUser The authenticated user.
     * @param User $userToDelete The user to be deleted.
     * @return bool
     */
    public function canDeleteContact(User $authUser, $entityId)
    {
        if ($authUser->hasPermissionTo('Contacts Delete Level 5', $entityId)) {
            return true; // Can delete any user
        }
        return false;
    }

    /**
     * Check if the given user is a child or the same user as the authenticated user.
     *
     * @param User $authUser The authenticated user.
     * @param User $userToCheck The user to check.
     * @return bool
     */
    // protected function isUserChildOrSelf(User $authUser, Contact $contactToCheck)
    // {
    //     $childrenIds = getUserChildrenIds($authUser->id);
    //     return in_array($contactToCheck->id, $childrenIds);
    // }
}
