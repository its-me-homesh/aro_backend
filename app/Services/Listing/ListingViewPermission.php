<?php

namespace App\Services\Listing;

use App\Models\Listing;
use App\Models\Document;
use App\Models\Note;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ListingViewPermission
{
    /**
     * Get the listings based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getListingsQuery(User $authUser, $entityId)
    {
        $query = Listing::where('entity_id', $entityId);
        if (
            $authUser->hasPermissionTo('Listings View Level 6', $entityId) ||
            $authUser->hasPermissionTo('Listings View Level 5', $entityId)
        ) {
            // Show all listings
            return $query;
        } elseif ($authUser->hasPermissionTo('Listings View Level 4', $entityId)) {
            // Show the listings of its department
            return $query->where(function ($q) use ($authUser) {
                $q->whereHas('user', function ($q) use ($authUser) {
                    $q->where('department_id', $authUser->department_id);
                })->orWhere('marketed_by_id
                ', auth()->user()->id);
            });
        } elseif ($authUser->hasPermissionTo('Listings View Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $query->where(function ($q) use ($userIds) {
                $q->whereIn('user_id', $userIds)->orWhere('marketed_by_id', auth()->user()->id);
            });
        } elseif ($authUser->hasPermissionTo('Listings View Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $query->where(function ($q) use ($userIds) {
                $q->whereIn('user_id', $userIds)->orWhere('marketed_by_id', auth()->user()->id);
            });
        } elseif ($authUser->hasPermissionTo('Listings View Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return $query->where(function ($q) {
                $q->where('user_id', auth()->user()->id)->orWhere('marketed_by_id', auth()->user()->id);
            });
        } else {
            // Show nothing
            return Listing::query()->where('id', 0);
        }
    }

    public function getNotesQuery(User $authUser, $entityId, $listingId)
    {
        if ($authUser->hasPermissionTo('Listings Notes Level 6', $entityId)) {
            // Show all listings
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Notes Level 5', $entityId)) {
            // Show all listings
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Notes Level 4', $entityId)) {
            // Show the listings of its department
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Listings Notes Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Notes Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Notes Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return Note::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Note::query()->where('id', 0);
        }
    }
    public function getDocumentsQuery(User $authUser, $entityId, $listingId)
    {
        if ($authUser->hasPermissionTo('Listings Documents Level 6', $entityId)) {
            // Show all listings
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Documents Level 5', $entityId)) {
            // Show all listings
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Documents Level 4', $entityId)) {
            // Show the listings of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $departmentUsers);
        } elseif ($authUser->hasPermissionTo('Listings Documents Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Documents Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Documents Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return Document::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Document::query()->where('id', 0);
        }
    }
    public function getUsersQuery(User $authUser, $entityId, $listingId)
    {
        if ($authUser->hasPermissionTo('Listings Users Level 6', $entityId)) {
            // Show all listings
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Users Level 5', $entityId)) {
            // Show all listings
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            });
        } elseif ($authUser->hasPermissionTo('Listings Users Level 4', $entityId)) {
            // Show the users of its department
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->where('department_id', $authUser->department_id);
        } elseif ($authUser->hasPermissionTo('Listings Users Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Users Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->whereIn('id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Users Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return User::whereHas('listings', function ($q) use ($listingId) {
                $q->where('listings.id', $listingId);
            })->where('id', $authUser->id);
        } else {
            // Show nothing
            return User::query()->where('id', 0);
        }
    }
    public function getEventsQuery(User $authUser, $entityId, $listing)
    {
        if ($authUser->hasPermissionTo('Listings Events Level 6', $entityId)) {
            // Show all listings
            return $listing->events();
        } elseif ($authUser->hasPermissionTo('Listings Events Level 5', $entityId)) {
            // Show all listings
            return $listing->events();
        } elseif ($authUser->hasPermissionTo('Listings Events Level 4', $entityId)) {
            // Show the listings of its department
            return $listing->events()->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Listings Events Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $listing->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Events Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $listing->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Events Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return $listing->events()->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return $listing->events()->where('id', 0);
        }
    }

    public function getTagsQuery(User $authUser, $entityId, $listing)
    {
        if ($authUser->hasPermissionTo('Listings Tags Level 6', $entityId)) {
            // Show all listings
            return $listing->tags();
        } elseif ($authUser->hasPermissionTo('Listings Tags Level 5', $entityId)) {
            // Show all listings
            return $listing->tags();
        } elseif ($authUser->hasPermissionTo('Listings Tags Level 4', $entityId)) {
            // Show the listings of its department
            return $listing->tags()->whereHas('user', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Listings Tags Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $listing->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Tags Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $listing->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Listings Tags Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return $listing->tags()->where('user_id', $authUser->id);
        } else {
            // Show nothing
            return $listing->tags()->where('id', 0);
        }
    }


    public function getActivityLogsQuery(User $authUser, $entityId, $listingId)
    {
        if ($authUser->hasPermissionTo('Listings Activity Log Level 6', $entityId)) {
            // Show all logs
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing');
        } elseif ($authUser->hasPermissionTo('Listings Activity Log Level 5', $entityId)) {
            // Show all listings
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing');
        } elseif ($authUser->hasPermissionTo('Listings Activity Log Level 4', $entityId)) {
            // Show the listings of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing')
                ->whereIn('causer_id', $departmentUsers)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Listings Activity Log Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Listings Activity Log Level 2', $entityId)) {
            // Show the authenticated user and its direct children's listing
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Listings Activity Log Level 1', $entityId)) {
            // Showing only the authenticated user's listings
            return Activity::where('subject_id', $listingId)->where('subject_type', 'App\Models\Listing')->where('causer_id', $authUser->id)->where('causer_type', 'App\Models\User');
        } else {
            // Show nothing
            return Activity::where('id', 0);
        }
    }
}
