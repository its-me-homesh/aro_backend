<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Exception;

class UserPermissionService
{
    public function canCreate($authUser, array $entityIds, $requestData): bool
    {
        try {
            if ($authUser->hasRole('Super Admin')) {
                return true;
            }

            foreach ($entityIds as $entityId) {
                if (! $authUser->hasPermissionTo('Users Create', $entityId)) {
                    return false; // Missing permission for one entity => deny
                }
            }
            return true; // Has permission for all entities
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function canEdit($authUser, $requestData,  $entityIds): bool
    {
        try {
            if ($authUser->hasRole('Super Admin')) {
                return true;
            }
            // If the user has "Users Edit All" permission for all entityIds, allow
            $hasEditAll = true;
            foreach ($entityIds as $entityId) {
                if (! $authUser->hasPermissionTo('Users Edit All', $entityId)) {
                    $hasEditAll = false;
                    break;
                }
            }
            if ($hasEditAll) {
                return true;
            }
            // Otherwise, fallback to checking "Users Edit" for each entity
            foreach ($entityIds as $entityId) {
                if (! $authUser->hasPermissionTo('Users Edit', $entityId)) {
                    return false;
                }
            }

            return true;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }
    public function canDelete($authUser, $entityId)
    {
        try {
            if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Users Delete', $entityId)) {
                return true;
            }
            return false;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            throw new \RuntimeException("Unable to fetch note#. {$message} (Line: {$line}, File: {$file})");
        }
    }

    public function canUpdateCredentials(User $authUser, $entityId, $user)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Users Credentials Update All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Users Credentials Update', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($user->id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canGetActivityLog($authUser, $entityId, $user)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Users Activity Logs All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Users Activity Logs', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($user->id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
}
