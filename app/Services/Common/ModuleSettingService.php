<?php

namespace App\Services\Common;

use App\Models\Module;
use App\Models\ModuleSetting;
use App\Models\User;

class ModuleSettingService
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

        $moduleId = Module::where('name', $moduleName)->first()->id;

        if ($moduleId == null) {
            return $moduleSettings;
        }

        $createPermissionLevel = $this->getPermissionLevel($user, $moduleId, 'Create', $entityId);

        if ($createPermissionLevel) {
            $createSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $createPermissionLevel, $entityId) {
                    $query->where('name', 'like', "%Create Level $createPermissionLevel%")
                        ->where('module_id', $moduleId)->where('entity_id', $entityId);
                })
                ->first();

            if ($createSettings) {
                $moduleSettings['create'] = json_decode($createSettings->create, true);
            }
        }

        $editPermissionLevel = $this->getPermissionLevel($user, $moduleId, 'Edit', $entityId);
        if ($editPermissionLevel) {
            $editSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $editPermissionLevel, $entityId) {
                    $query->where('name', 'like', "%Edit Level $editPermissionLevel%")
                        ->where('module_id', $moduleId)->where('entity_id', $entityId);
                })
                ->first();

            if ($editSettings) {
                $moduleSettings['edit'] = json_decode($editSettings->edit, true);
            }
        }

        $advanceFilterPermissionLevel = $this->getPermissionLevel($user, $moduleId, 'Advance Filter', $entityId);
        if ($advanceFilterPermissionLevel) {
            $advanceFilterSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $advanceFilterPermissionLevel, $entityId) {
                    $query->where('name', 'like', "%Advance Filter Level $advanceFilterPermissionLevel%")
                        ->where('entity_id', $entityId)
                        ->where('module_id', $moduleId);
                })
                ->first();

            if ($advanceFilterSettings) {
                $moduleSettings['advance_filter'] = json_decode($advanceFilterSettings->advance_filter, true);
            }
        }

        $viewPermissionLevel = $this->getPermissionLevel($user, $moduleId, 'View', $entityId);
        if ($viewPermissionLevel) {
            $viewSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $viewPermissionLevel, $entityId) {

                    $query->where('name', 'like', "%View Level $viewPermissionLevel%")
                        ->where('entity_id', $entityId)
                        ->where('module_id', $moduleId);
                })
                ->first();

            if ($viewSettings) {
                $moduleSettings['view'] = json_decode($viewSettings->view, true);
            }
        }

        $deletePermissionLevel = $this->getPermissionLevel($user, $moduleId, 'Delete', $entityId);
        if ($deletePermissionLevel) {
            $deleteSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $deletePermissionLevel, $entityId) {
                    $query->where('name', 'like', "%Delete Level $deletePermissionLevel%")
                        ->where('entity_id', $entityId)
                        ->where('module_id', $moduleId);
                })
                ->first();

            if ($deleteSettings) {
                $moduleSettings['delete'] = json_decode($deleteSettings->delete, true);
            }
        }

        $listPermissionLevel = $this->getPermissionLevel($user, $moduleId, 'List', $entityId);
        if ($listPermissionLevel) {
            $listSettings = ModuleSetting::where('module_id', $moduleId)
                ->whereHas('permission', function ($query) use ($moduleId, $listPermissionLevel, $entityId) {
                    $query->where('name', 'like', "%List Level $listPermissionLevel%")
                        ->where('entity_id', $entityId)
                        ->where('module_id', $moduleId);
                })
                ->first();
            if ($listSettings) {
                $moduleSettings['list'] = json_decode($listSettings->list, true);
            }
        }


        return $moduleSettings;
    }

    private function getPermissionLevel($user, $moduleId, $permissionType, $entityId)
    {
        $module = Module::findOrFail($moduleId);
        $moduleName = $module->name;

        for ($level = 6; $level >= 1; $level--) {
            if ($user->hasPermissionTo("$moduleName $permissionType Level $level", $entityId)) {
                return $level;
            }
        }

        return null;
    }
}
