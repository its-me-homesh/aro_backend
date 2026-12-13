<?php

namespace App\Services\Lead;

use App\Models\ModuleSetting;
use App\Models\Lead;
use App\Models\User;
use Spatie\Permission\Models\Permission;

class LeadAdvanceFilterPermission
{
    /**
     * Get the users based on the authenticated user's view permissions.
     *
     * @param User $authUser The authenticated user.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getLeadAdvanceFilterQuery(User $authUser)
    {
        $filterPermissions = [
            'Leads Advance Filter Level 1',
            'Leads Advance Filter Level 2',
            'Leads Advance Filter Level 3',
            'Leads Advance Filter Level 4',
            'Leads Advance Filter Level 5',
            'Leads Advance Filter Level 6',
        ];

        $permissions = Permission::whereIn('name', $filterPermissions)->get();
        if ($authUser->hasPermissionTo('Leads Advance Filter Level 6')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 6')->first()->id) ?? [];
        } elseif ($authUser->hasPermissionTo('Leads Advance Filter Level 5')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 5')->first()->id) ?? [];
        } elseif ($authUser->hasPermissionTo('Leads Advance Filter Level 4')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 4')->first()->id) ?? [];
        } elseif ($authUser->hasPermissionTo('Leads Advance Filter Level 3')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 3')->first()->id) ?? [];
        } elseif ($authUser->hasPermissionTo('Leads Advance Filter Level 2')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 2')->first()->id) ?? [];
        } elseif ($authUser->hasPermissionTo('Leads Advance Filter Level 1')) {
            return ModuleSetting::where('permission_id', $permissions->where('name', 'Leads Advance Filter Level 1')->first()->id) ?? [];
        } else {
            // Show nothing
            return ModuleSetting::query()->where('id', 0);
        }
    }
}
