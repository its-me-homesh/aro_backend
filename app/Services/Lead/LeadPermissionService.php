<?php
namespace App\Services\Lead;

use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Lead;

class LeadPermissionService
{

    public function canCreate(User $authUser, $entityId,  $newLeadData)
    {
        $authUser = auth()->user();
        
        if ($authUser->hasRole('Super Admin')) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Create', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($newLeadData['user_id'], $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canView($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads View All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads View', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canEdit(User $authUser, $entityId, Lead $leadToEdit)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Edit All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Edit', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($leadToEdit->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canDelete(User $authUser, $entityId)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Delete All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Delete', $entityId)) {
            return true;
            
        }
        return false;
    }
    public function canCreateOrFetchNote($authUser, $entityId, $lead) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Notes All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Notes', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canCreatePreferences(User $authUser, $entityId, Lead $leadToEdit)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Preferences Create All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Preferences Create', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($leadToEdit->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }


    public function canCreateEvents(User $authUser, $entityId, Lead $leadToEdit)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Preferences Create All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Preferences Create', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($leadToEdit->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    
    public function canGetPerferenceList(User $authUser, $entityId, Lead $leadToEdit)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Preferences List All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Preferences List', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($leadToEdit->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canDeletePreference(User $authUser, $entityId, Lead $leadToEdit)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Preferences Delete All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Preferences Delete', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($leadToEdit->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canGetStatusHistory($authUser, $entityId, $lead)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Status History All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Status History', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canGetUserHistory($authUser, $entityId, $lead)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads User History All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads User History', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canGetActivityLog($authUser, $entityId, $lead)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Leads Activity Logs All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Leads Activity Logs', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($lead->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;   
    }

}
