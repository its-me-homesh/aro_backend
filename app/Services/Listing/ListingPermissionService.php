<?php

namespace App\Services\Listing;
use Illuminate\Support\Facades\Log;
class ListingPermissionService
{
    public function canCreate($authUser, $requestData, $entityId)
    {
        $authUser = auth()->user();
        if ($authUser->hasRole('Super Admin')) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Create', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($requestData['user_id'], $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canView($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings View All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings View', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canEdit($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Edit All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Edit', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canPublish($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin')) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Publish', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canUnpublish($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin')) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Unpublish', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canDelete($authUser, $entityId, $listing)
    {

        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Delete All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Delete', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canAddFloorPlans($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Add Floor Plans All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Add Floor Plans', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canDeleteFloorPlans($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Delete Floor Plans All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Delete Floor Plans', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canAddDocuments($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Add Documents All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Add Documents', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canDeleteDocuments($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Delete Documents All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Delete Documents', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canAddGallery($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Add Gallery All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Add Gallery', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canEditGallery($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Edit Gallery All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Edit Gallery', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canDeleteGallery($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Delete Gallery All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Delete Gallery', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canGetStatusHistory($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Status History All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Status History', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canGetUserHistory($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings User History All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings User History', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canGetActivityLog($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Activity Logs All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Activity Logs', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;   
    }
    public function canCreateOrFetchNote($authUser, $entityId, $listing) 
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Notes All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Notes', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
    public function canGetDocuments($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Documents All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Documents', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canGetGallery($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Documents All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Documents', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }

    public function canGetFloorplans($authUser, $entityId, $listing)
    {
        if ($authUser->hasRole('Super Admin') || $authUser->hasPermissionTo('Listings Floor Plans All', $entityId)) {
            return true;
        } elseif ($authUser->hasPermissionTo('Listings Floor Plans', $entityId)) {
            $childrensIds = getUserChildrenIdsByID($authUser->id);
            if (in_array($listing->user_id, $childrensIds)) {
                return true;
            }
        }
        return false;
    }
}
