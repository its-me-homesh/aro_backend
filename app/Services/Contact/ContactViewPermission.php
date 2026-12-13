<?php

namespace App\Services\Contact;

use App\Models\Contact;
use App\Models\Document;
use App\Models\Entity;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Note;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ContactViewPermission
{
    /**
     * Get the contacts based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getContactsQuery(User $authUser, $entityId)
    {
        if ($authUser->hasPermissionTo('Contacts View Level 6', $entityId)) {
            // Show all contacts
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts View Level 5', $entityId)) {
            // Show all contacts
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts View Level 4', $entityId)) {
            // Show the contacts of its department
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Contacts View Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Contacts View Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Contact::whereHas('entities', function ($q) use ($entityId) {
                $q->where('entities.id', $entityId);
            })->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('id', $userIds);
            });
        } elseif ($authUser->hasPermissionTo('Contacts View Level 1', $entityId)) {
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

    public function getNotesQuery(User $authUser, $entityId, $contactId)
    {
        if ($authUser->hasPermissionTo('Contacts Notes Level 6', $entityId)) {
            // Show all contacts
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Notes Level 5', $entityId)) {
            // Show all contacts
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Notes Level 4', $entityId)) {
            // Show the contacts of its department
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Notes Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Notes Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Notes Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return Note::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Note::query()->where('id', 0);
        }
    }
    public function getDocumentsQuery(User $authUser, $entityId, $contactId)
    {
        if ($authUser->hasPermissionTo('Contacts Documents Level 6', $entityId)) {
            // Show all contacts
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Documents Level 5', $entityId)) {
            // Show all contacts
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Documents Level 4', $entityId)) {
            // Show the contacts of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('created_by_id', $departmentUsers);
        } elseif ($authUser->hasPermissionTo('Contacts Documents Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Documents Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Documents Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return Document::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Document::query()->where('id', 0);
        }
    }
    public function getUsersQuery(User $authUser, $entityId, $contactId)
    {
        if ($authUser->hasPermissionTo('Contacts Users Level 6', $entityId)) {
            // Show all contacts
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 5', $entityId)) {
            // Show all contacts
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 4', $entityId)) {
            // Show the users of its department
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->where('department_id', $authUser->department_id);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->whereIn('id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return User::whereHas('contacts', function ($q) use ($contactId) {
                $q->where('contacts.id', $contactId);
            })->where('id', $authUser->id);
        } else {
            // Show nothing
            return User::query()->where('id', 0);
        }
    }
    public function getListingsQuery(User $authUser, $entityId, $contactId)
    {
        if ($authUser->hasPermissionTo('Contacts Listings Level 6', $entityId)) {
            // Show all contacts
            return Listing::where('contact_id', $contactId)->where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 5', $entityId)) {
            // Show all contacts
            return Listing::where('contact_id', $contactId)->where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 4', $entityId)) {
            // Show the users of its department
            return Listing::where('contact_id', $contactId)->whereHas('user', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            })->where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Listing::where('contact_id', $contactId)->whereIn('user_id', $userIds)
                ->where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Listing::where('contact_id', $contactId)->whereIn('user_id', $userIds)
                ->where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Contacts Users Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return Listing::where('contact_id', $contactId)->where('user_id', $authUser->id)
                ->where('entity_id', $entityId);
        } else {
            // Show nothing
            return Listing::query()->where('id', 0);
        }
    }
    public function getEventsQuery(User $authUser, $entityId, $contact)
    {
        if ($authUser->hasPermissionTo('Contacts Events Level 6', $entityId)) {
            // Show all contacts
            return $contact->events();
        } elseif ($authUser->hasPermissionTo('Contacts Events Level 5', $entityId)) {
            // Show all contacts
            return $contact->events();
        } elseif ($authUser->hasPermissionTo('Contacts Events Level 4', $entityId)) {
            // Show the contacts of its department
            return $contact->events()->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Events Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $contact->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Events Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $contact->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Events Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return $contact->events()->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return $contact->events()->where('id', 0);
        }
    }

    public function getTagsQuery(User $authUser, $entityId, $contact)
    {
        if ($authUser->hasPermissionTo('Contacts Tags Level 6', $entityId)) {
            // Show all contacts
            return $contact->tags();
        } elseif ($authUser->hasPermissionTo('Contacts Tags Level 5', $entityId)) {
            // Show all contacts
            return $contact->tags();
        } elseif ($authUser->hasPermissionTo('Contacts Tags Level 4', $entityId)) {
            // Show the contacts of its department
            return $contact->tags()->whereHas('user', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Contacts Tags Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $contact->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Tags Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $contact->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Contacts Tags Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return $contact->tags()->where('user_id', $authUser->id);
        } else {
            // Show nothing
            return $contact->tags()->where('id', 0);
        }
    }


    public function getActivityLogsQuery(User $authUser, $entityId, $contactId)
    {
        if ($authUser->hasPermissionTo('Contacts Activity Log Level 6', $entityId)) {
            // Show all logs
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact');
        } elseif ($authUser->hasPermissionTo('Contacts Activity Log Level 5', $entityId)) {
            // Show all contacts
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact');
        } elseif ($authUser->hasPermissionTo('Contacts Activity Log Level 4', $entityId)) {
            // Show the contacts of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact')
                ->whereIn('causer_id', $departmentUsers)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Contacts Activity Log Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Contacts Activity Log Level 2', $entityId)) {
            // Show the authenticated user and its direct children's contact
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Contacts Activity Log Level 1', $entityId)) {
            // Showing only the authenticated user's contacts
            return Activity::where('subject_id', $contactId)->where('subject_type', 'App\Models\Contact')->whereIn('causer_id', $authUser->id)->where('causer_type', 'App\Models\User');
        } else {
            // Show nothing
            return Activity::where('id', 0);
        }
    }
}
