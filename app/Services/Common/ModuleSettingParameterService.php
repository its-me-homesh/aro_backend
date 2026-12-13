<?php

namespace App\Services\Common;

use App\Models\Module;
use App\Models\ModuleSetting;
use App\Models\User;

class ModuleSettingParameterService
{
    public function getModuleSettingsByPermissions(User $user, $moduleName, $entityId)
    {
        $moduleSettings = [];
        $moduleSettings['create'] = [];
        $moduleSettings['edit'] = [];
        $moduleSettings['advance_filter'] = [];
        $moduleSettings['view'] = [];
        $moduleSettings['delete'] = [];
        $moduleSettings['list'] = [];

        $permissionTypes = ['create' => 'Create', 'edit' => 'Edit', 'advance_filter' => 'Advance Filter', 'view' => 'View', 'delete' => 'Delete', 'list' => 'List'];

        $moduleId = Module::where('name', $moduleName)->first()->id;

        if ($moduleId == null) {
            return $moduleSettings;
        }
        foreach ($permissionTypes as $permissionTypeKey => $permissionType) {
            $hasPermission = $user->hasPermissionTo("$moduleName $permissionType", $entityId);
            if ($hasPermission) {
                $setting = ModuleSetting::where('module_id', $moduleId)
                    ->whereHas('permission', function ($query) use ($moduleName, $permissionType, $entityId) {
                        $query->where('name', 'like', "%$moduleName $permissionType%")->where('entity_id', $entityId);
                    })
                    ->first();
                if ($setting) {
                    $moduleSettings[$permissionTypeKey] = json_decode($setting[$permissionTypeKey], true);
                } else {
                    $setting = ModuleSetting::where('module_id', $moduleId)
                        ->whereHas('permission', function ($query) use ($moduleName, $permissionType) {
                            $query->where('name', 'like', "%$moduleName $permissionType%");
                        })
                        ->first();
                    if ($setting) {
                        $moduleSettings[$permissionTypeKey] = json_decode($setting[$permissionTypeKey], true);
                    }
                }
            }
        }
        return $moduleSettings;
    }
}
