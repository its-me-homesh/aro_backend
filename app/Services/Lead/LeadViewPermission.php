<?php

namespace App\Services\Lead;

use App\Models\Document;
use App\Models\Entity;
use App\Models\Event;
use App\Models\Lead;
use App\Models\Listing;
use App\Models\Note;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class LeadViewPermission
{
    /**
     * Get the leads based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getLeadsQuery(User $authUser, $entityId)
    {


        // if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads View All', $entityId)) {
        //     return true;
        // } elseif ($authUser->hasPermissionTo('Leads View', $entityId)) {
        //     $userIds = getUserAllChildrenIds($authUser->id, $entityId);
        //     return Lead::where('entity_id', $entityId)
        //         ->whereHas('user', function ($q) use ($userIds) {
        //             $q->whereIn('id', $userIds);
        //         });
        // }
        // return false;


        if (
            $authUser->hasPermissionTo('Leads View Level 6', $entityId) ||
            $authUser->hasPermissionTo('Leads View Level 5', $entityId)
        ) {
            // Show all leads
            return Lead::where('entity_id', $entityId);
        } elseif ($authUser->hasPermissionTo('Leads View Level 4', $entityId)) {
            // Show the leads of its department
            return Lead::where('entity_id', $entityId)
                ->whereHas('user', function ($q) use ($authUser) {
                    $q->where('department_id', $authUser->department_id);
                });
        } elseif ($authUser->hasPermissionTo('Leads View Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Lead::where('entity_id', $entityId)
                ->whereHas('user', function ($q) use ($userIds) {
                    $q->whereIn('id', $userIds);
                });
        } elseif ($authUser->hasPermissionTo('Leads View Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Lead::where('entity_id', $entityId)
                ->whereHas('user', function ($q) use ($userIds) {
                    $q->whereIn('id', $userIds);
                });
        } elseif ($authUser->hasPermissionTo('Leads View Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return Lead::where('entity_id', $entityId)
                ->whereHas('user', function ($q) use ($authUser) {
                    $q->where('id', $authUser->id);
                });
        } else {
            // Show nothing
            return Lead::query()->where('id', 0);
        }
    }

    public function getNotesQuery(User $authUser, $entityId, $leadId)
    {
        if ($authUser->hasPermissionTo('Leads Notes Level 6', $entityId)) {
            // Show all leads
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            });
        } elseif ($authUser->hasPermissionTo('Leads Notes Level 5', $entityId)) {
            // Show all leads
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            });
        } elseif ($authUser->hasPermissionTo('Leads Notes Level 4', $entityId)) {
            // Show the leads of its department
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Leads Notes Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Notes Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Notes Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return Note::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Note::query()->where('id', 0);
        }
    }
    public function getDocumentsQuery(User $authUser, $entityId, $leadId)
    {
        if ($authUser->hasPermissionTo('Leads Documents Level 6', $entityId)) {
            // Show all leads
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            });
        } elseif ($authUser->hasPermissionTo('Leads Documents Level 5', $entityId)) {
            // Show all leads
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            });
        } elseif ($authUser->hasPermissionTo('Leads Documents Level 4', $entityId)) {
            // Show the leads of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $departmentUsers);
        } elseif ($authUser->hasPermissionTo('Leads Documents Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Documents Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Documents Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return Document::whereHas('leads', function ($q) use ($leadId) {
                $q->where('leads.id', $leadId);
            })->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return Document::query()->where('id', 0);
        }
    }

    public function getEventsQuery(User $authUser, $entityId, $lead)
    {
        if ($authUser->hasPermissionTo('Leads Events Level 6', $entityId)) {
            // Show all leads
            return $lead->events();
        } elseif ($authUser->hasPermissionTo('Leads Events Level 5', $entityId)) {
            // Show all leads
            return $lead->events();
        } elseif ($authUser->hasPermissionTo('Leads Events Level 4', $entityId)) {
            // Show the leads of its department
            return $lead->events()->whereHas('createdBy', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Leads Events Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $lead->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Events Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $lead->events()->whereIn('created_by_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Events Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return $lead->events()->where('created_by_id', $authUser->id);
        } else {
            // Show nothing
            return $lead->events()->where('id', 0);
        }
    }

    public function getTagsQuery(User $authUser, $entityId, $lead)
    {
        if ($authUser->hasPermissionTo('Leads Tags Level 6', $entityId)) {
            // Show all leads
            return $lead->tags();
        } elseif ($authUser->hasPermissionTo('Leads Tags Level 5', $entityId)) {
            // Show all leads
            return $lead->tags();
        } elseif ($authUser->hasPermissionTo('Leads Tags Level 4', $entityId)) {
            // Show the leads of its department
            return $lead->tags()->whereHas('user', function ($q) use ($authUser) {
                $q->where('department_id', $authUser->department_id);
            });
        } elseif ($authUser->hasPermissionTo('Leads Tags Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return $lead->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Tags Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return $lead->tags()->whereIn('user_id', $userIds);
        } elseif ($authUser->hasPermissionTo('Leads Tags Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return $lead->tags()->where('user_id', $authUser->id);
        } else {
            // Show nothing
            return $lead->tags()->where('id', 0);
        }
    }


    public function getActivityLogsQuery(User $authUser, $entityId, $leadId)
    {
        if ($authUser->hasPermissionTo('Leads Activity Log Level 6', $entityId)) {
            // Show all logs
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead');
        } elseif ($authUser->hasPermissionTo('Leads Activity Log Level 5', $entityId)) {
            // Show all leads
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead');
        } elseif ($authUser->hasPermissionTo('Leads Activity Log Level 4', $entityId)) {
            // Show the leads of its department
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entityId);
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead')
                ->whereIn('causer_id', $departmentUsers)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Leads Activity Log Level 3', $entityId)) {
            // Show the authenticated user and its all children
            $userIds = getUserAllChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Leads Activity Log Level 2', $entityId)) {
            // Show the authenticated user and its direct children's lead
            $userIds = getUserDirectChildrenIds($authUser->id, $entityId);
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead')
                ->whereIn('causer_id', $userIds)->where('causer_type', 'App\Models\User');
        } elseif ($authUser->hasPermissionTo('Leads Activity Log Level 1', $entityId)) {
            // Showing only the authenticated user's leads
            return Activity::where('subject_id', $leadId)->where('subject_type', 'App\Models\Lead')->whereIn('causer_id', $authUser->id)->where('causer_type', 'App\Models\User');
        } else {
            // Show nothing
            return Activity::where('id', 0);
        }
    }
}
