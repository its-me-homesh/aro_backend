<?php

namespace App\Services\Common;

use App\Models\User;

class UserQueryByType
{
    /**
     * Get the contacts based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getUserQuery(User $authUser, $type, $module, $entityId)
    {
        $superAdmin = $authUser->hasRole('Super Admin');
        if ($type == "Create") {
            if ($authUser->hasPermissionTo($module . ' Create Level 6', $entityId)) {
                // Show all contacts
                return User::where(function ($query) use ($entityId, $superAdmin) {
                    $query->whereHas('entities', function ($q) use ($entityId) {
                        $q->where('entities.id', $entityId)
                            ->where('entities.active', true);
                    })
                        ->when($superAdmin, function ($q) {
                            $q->orWhereHas('roles', function ($q) {
                                $q->where('name', 'Super Admin');
                            });
                        });
                });
            } elseif ($authUser->hasPermissionTo($module . ' Create Level 5', $entityId)) {
                // Show all contacts
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                });
            } elseif ($authUser->hasPermissionTo($module . ' Create Level 4', $entityId)) {
                // Show the contacts of its department
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->where('department_id', $authUser->department_id);
            } elseif ($authUser->hasPermissionTo($module . ' Create Level 3', $entityId)) {
                // Show the authenticated user and its all children
                $userIds = getUserAllChildrenIds($authUser->id, $entityId);
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->whereIn('id', $userIds);
            } elseif ($authUser->hasPermissionTo($module . ' Create Level 2', $entityId)) {
                // Show the authenticated user and its direct children's contact
                $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->whereIn('id', $userIds);
            } elseif ($authUser->hasPermissionTo($module . ' Create Level 1', $entityId)) {
                // Showing only the authenticated user's contacts
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->where('id', $authUser->id);
            } else {
                // Show nothing
                return User::query()->where('id', 0);
            }
        } elseif ($type == "Edit") {
            if ($authUser->hasPermissionTo($module . ' Edit Level 6', $entityId)) {
                // Show all contacts
                return User::where(function ($query) use ($entityId, $superAdmin) {
                    $query->whereHas('entities', function ($q) use ($entityId) {
                        $q->where('entities.id', $entityId)
                            ->where('entities.active', true);
                    })
                        ->when($superAdmin, function ($q) {
                            $q->orWhereHas('roles', function ($q) {
                                $q->where('name', 'Super Admin');
                            });
                        });
                });
            } elseif ($authUser->hasPermissionTo($module . ' Edit Level 5', $entityId)) {
                // Show all contacts
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                });
            } elseif ($authUser->hasPermissionTo($module . ' Edit Level 4', $entityId)) {
                // Show the contacts of its department
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->where('department_id', $authUser->department_id);
            } elseif ($authUser->hasPermissionTo($module . ' Edit Level 3', $entityId)) {
                // Show the authenticated user and its all children
                $userIds = getUserAllChildrenIds($authUser->id, $entityId);
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->whereIn('id', $userIds);
            } elseif ($authUser->hasPermissionTo($module . ' Edit Level 2', $entityId)) {
                // Show the authenticated user and its direct children's contact
                $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->whereIn('id', $userIds);
            } elseif ($authUser->hasPermissionTo($module . ' Edit Level 1', $entityId)) {
                // Showing only the authenticated user's
                return User::whereHas('entities', function ($q) use ($entityId) {
                    $q->where('entities.id', $entityId)->where('entities.active', true);
                })->where('id', $authUser->id);
            } else {
                // Show nothing
                return User::query()->where('id', 0);
            }
        }
    }
}
