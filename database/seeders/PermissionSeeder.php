<?php

namespace Database\Seeders;

use App\Models\Entity;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $entities = Entity::all();
        $additionalPermissions = array();
        foreach ($entities as $entity)
            $additionalPermissions[] = [
                ['name' => 'Roles View', 'module' => 'Roles', 'label' => 'View', 'group' => 'Interface'],
                ['name' => 'Roles List', 'module' => 'Roles', 'label' => 'List', 'group' => 'Interface'],
                ['name' => 'Roles Create', 'module' => 'Roles', 'label' => 'Create', 'group' => 'Interface'],
                ['name' => 'Roles Edit', 'module' => 'Roles', 'label' => 'Edit', 'group' => 'Interface'],
                ['name' => 'Roles Delete', 'module' => 'Roles', 'label' => 'Delete', 'group' => 'Interface'],
                ['name' => 'Permissions View', 'module' => 'Permissions', 'label' => 'View', 'group' => 'Interface'],
                ['name' => 'Permissions Create', 'module' => 'Permissions', 'label' => 'Create', 'group' => 'Interface'],
                ['name' => 'Permissions List', 'module' => 'Permissions', 'label' => 'List', 'group' => 'Interface'],
                ['name' => 'Permissions Edit', 'module' => 'Permissions', 'label' => 'Edit', 'group' => 'Interface'],
                ['name' => 'Permissions Delete', 'module' => 'Permissions', 'label' => 'Delete', 'group' => 'Interface'],

                ['name' => 'Settings Edit', 'module' => 'Settings', 'label' => 'Settings', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Settings View', 'module' => 'Settings', 'label' => 'Settings', 'group' => 'Interface', 'entity_id' => $entity->id],

                // Listings Permissions
                ['name' => 'Listings List', 'module' => 'Listings', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings List All', 'module' => 'Listings', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings View', 'module' => 'Listings', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings View All', 'module' => 'Listings', 'label' => 'View All', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings Create', 'module' => 'Listings', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Edit', 'module' => 'Listings', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Edit All', 'module' => 'Listings', 'label' => 'Edit All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete', 'module' => 'Listings', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete All', 'module' => 'Listings', 'label' => 'Delete All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Notes', 'module' => 'Listings', 'label' => 'Notes', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Notes All', 'module' => 'Listings', 'label' => 'Notes All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings User History', 'module' => 'Listings', 'label' => 'User History', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings User History All', 'module' => 'Listings', 'label' => 'User History All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Status History', 'module' => 'Listings', 'label' => 'Status History', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Status History All', 'module' => 'Listings', 'label' => 'Status History All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Activity Logs', 'module' => 'Listings', 'label' => 'Activity Logs', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Activity Logs All', 'module' => 'Listings', 'label' => 'Activity Logs All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Documents', 'module' => 'Listings', 'label' => 'Documents', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Documents All', 'module' => 'Listings', 'label' => 'Documents All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Floor Plans', 'module' => 'Listings', 'label' => 'Floor Plans', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Floor Plans All', 'module' => 'Listings', 'label' => 'Floor Plans All', 'group' => 'Interface', 'entity_id' => $entity->id], // done
                ['name' => 'Listings Gallery', 'module' => 'Listings', 'label' => 'Gallery', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Gallery All', 'module' => 'Listings', 'label' => 'Gallery All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Documents', 'module' => 'Listings', 'label' => 'Add Documents', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Documents All', 'module' => 'Listings', 'label' => 'Add Documents All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Floor Plans', 'module' => 'Listings', 'label' => 'Add Floor Plans', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Floor Plans All', 'module' => 'Listings', 'label' => 'Add Floor Plans All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Gallery', 'module' => 'Listings', 'label' => 'Add Gallery', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Add Gallery All', 'module' => 'Listings', 'label' => 'Add Gallery All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Edit Gallery', 'module' => 'Listings', 'label' => 'Edit Gallery', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Edit Gallery All', 'module' => 'Listings', 'label' => 'Edit Gallery All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Documents', 'module' => 'Listings', 'label' => 'Delete Documents', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Documents All', 'module' => 'Listings', 'label' => 'Delete Documents All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Floor Plans', 'module' => 'Listings', 'label' => 'Delete Floor Plan', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Floor Plans All', 'module' => 'Listings', 'label' => 'Delete Floor Plan All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Gallery', 'module' => 'Listings', 'label' => 'Delete Gallery', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Listings Delete Gallery All', 'module' => 'Listings', 'label' => 'Delete Gallery All', 'group' => 'Interface', 'entity_id' => $entity->id], //done

                ['name' => 'Listings Publish', 'module' => 'Listings', 'label' => 'Publish', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings Unpublish', 'module' => 'Listings', 'label' => 'Unpublish', 'group' => 'Interface', 'entity_id' => $entity->id],

                ['name' => 'Listings Approve', 'module' => 'Listings', 'label' => 'Approve', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings Reject', 'module' => 'Listings', 'label' => 'Reject', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings Archive', 'module' => 'Listings', 'label' => 'Archive', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Listings Unarchive', 'module' => 'Listings', 'label' => 'Unarchive', 'group' => 'Interface', 'entity_id' => $entity->id],

                // User Permissions
                ['name' => 'Users View', 'module' => 'Users', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Users View All', 'module' => 'Users', 'label' => 'View All', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Users Create', 'module' => 'Users', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users List', 'module' => 'Users', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users List All', 'module' => 'Users', 'label' => 'List All', 'group' => 'Interface', 'entity_id' => $entity->id], //dme
                ['name' => 'Users Edit', 'module' => 'Users', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users Edit All', 'module' => 'Users', 'label' => 'Edit All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users Delete', 'module' => 'Users', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users Activity Logs', 'module' => 'Users', 'label' => 'Activity Logs', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users Activity Logs All', 'module' => 'Users', 'label' => 'Activity Logs All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Users Credentials Update', 'module' => 'Users', 'label' => 'Update', 'group' => 'Interface'], // done
                ['name' => 'Users Credentials Update All', 'module' => 'Users', 'label' => 'Update', 'group' => 'Interface'], // done

                // Leads Permissions
                ['name' => 'Leads List', 'module' => 'Leads', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Leads List All', 'module' => 'Leads', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Leads View', 'module' => 'Leads', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads View All', 'module' => 'Leads', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Create', 'module' => 'Leads', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Edit', 'module' => 'Leads', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Edit All', 'module' => 'Leads', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Delete', 'module' => 'Leads', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Delete All', 'module' => 'Leads', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Notes', 'module' => 'Leads', 'label' => 'Notes', 'group' => 'Interface', 'entity_id' => $entity->id], // done
                ['name' => 'Leads Notes All', 'module' => 'Leads', 'label' => 'Notes All', 'group' => 'Interface', 'entity_id' => $entity->id], // done
                ['name' => 'Leads Preferences List', 'module' => 'Leads', 'label' => 'Leads Preferences List', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Preferences List All', 'module' => 'Leads', 'label' => 'Leads Preferences List All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Preferences Create', 'module' => 'Leads', 'label' => 'Leads Preferences Create', 'group' => 'Interface', 'entity_id' => $entity->id], //dne
                ['name' => 'Leads Preferences Create All', 'module' => 'Leads', 'label' => 'Leads Preferences Create All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Preferences Delete', 'module' => 'Leads', 'label' => 'Leads Preferences Delete', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Preferences Delete All', 'module' => 'Leads', 'label' => 'Leads Preferences Delete All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads User History', 'module' => 'Leads', 'label' => 'User History', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads User History All', 'module' => 'Leads', 'label' => 'User History All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Status History', 'module' => 'Leads', 'label' => 'Status History', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Status History All', 'module' => 'Leads', 'label' => 'Status History All', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Activity Logs', 'module' => 'Leads', 'label' => 'Activity Logs', 'group' => 'Interface', 'entity_id' => $entity->id], //done
                ['name' => 'Leads Activity Logs All', 'module' => 'Leads', 'label' => 'Activity Logs All', 'group' => 'Interface', 'entity_id' => $entity->id], //done

                ['name' => 'Leads Events', 'module' => 'Leads', 'label' => 'Events', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Leads Events All', 'module' => 'Leads', 'label' => ' vents All', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Leads Events Create', 'module' => 'Leads', 'label' => 'Events Create', 'group' => 'Interface', 'entity_id' => $entity->id],
                ['name' => 'Leads Events Create All', 'module' => 'Leads', 'label' => 'Events Create All', 'group' => 'Interface', 'entity_id' => $entity->id],
                

                ['name' => 'Projects View', 'module' => 'Projects', 'label' => 'View', 'group' => 'Interface'], // done
                ['name' => 'Projects Create', 'module' => 'Projects', 'label' => 'Create', 'group' => 'Interface'], //done
                ['name' => 'Projects List', 'module' => 'Projects', 'label' => 'List', 'group' => 'Interface'], //done
                ['name' => 'Projects Edit', 'module' => 'Projects', 'label' => 'Edit', 'group' => 'Interface'], //done
                ['name' => 'Projects Delete', 'module' => 'Projects', 'label' => 'Delete', 'group' => 'Interface'], //done
                ['name' => 'Projects Activity Logs', 'module' => 'Projects', 'label' => 'Activity Logs', 'group' => 'Interface'], //done

                ['name' => 'Developers View', 'module' => 'Developers', 'label' => 'View', 'group' => 'Interface'], // done
                ['name' => 'Developers Create', 'module' => 'Developers', 'label' => 'Create', 'group' => 'Interface'], // done
                ['name' => 'Developers List', 'module' => 'Developers', 'label' => 'List', 'group' => 'Interface'], // done
                ['name' => 'Developers Edit', 'module' => 'Developers', 'label' => 'Edit', 'group' => 'Interface'], // done
                ['name' => 'Developers Delete', 'module' => 'Developers', 'label' => 'Delete', 'group' => 'Interface'], // done
                ['name' => 'Developers Activity Logs', 'module' => 'Developers', 'label' => 'Activity Logs', 'group' => 'Interface'], // done


                ['name' => 'Locations View', 'module' => 'Locations', 'label' => 'View', 'group' => 'Interface'],
                ['name' => 'Locations Create', 'module' => 'Locations', 'label' => 'Create', 'group' => 'Interface'],
                ['name' => 'Locations List', 'module' => 'Locations', 'label' => 'List', 'group' => 'Interface'],
                ['name' => 'Locations Edit', 'module' => 'Locations', 'label' => 'Edit', 'group' => 'Interface'],
                ['name' => 'Locations Delete', 'module' => 'Locations', 'label' => 'Delete', 'group' => 'Interface'],
                ['name' => 'Locations Activity Logs', 'module' => 'Locations', 'label' => 'Activity Logs', 'group' => 'Interface'],

                // Entities
                ['name' => 'Entities View', 'module' => 'Entities', 'label' => 'View', 'group' => 'Interface'],
                ['name' => 'Entities Create', 'module' => 'Entities', 'label' => 'Create', 'group' => 'Interface'],
                ['name' => 'Entities List', 'module' => 'Entities', 'label' => 'List', 'group' => 'Interface'],
                ['name' => 'Entities Edit', 'module' => 'Entities', 'label' => 'Edit', 'group' => 'Interface'],
                ['name' => 'Entities Delete', 'module' => 'Entities', 'label' => 'Delete', 'group' => 'Interface'],
                ['name' => 'Entities Activity Logs', 'module' => 'Entities', 'label' => 'Activity Logs', 'group' => 'Interface'],


                // Dashboard
                ['name' => 'Listing Overview', 'module' => 'Dashboard', 'label' => 'View', 'group' => 'Interface'],
                ['name' => 'Lead Overview', 'module' => 'Dashboard', 'label' => 'Create', 'group' => 'Interface'],
                ['name' => 'User Overview', 'module' => 'Dashboard', 'label' => 'List', 'group' => 'Interface'],
                ['name' => 'Listing Statistics', 'module' => 'Dashboard', 'label' => 'Edit', 'group' => 'Interface'],
                ['name' => 'Lead Statistics', 'module' => 'Dashboard', 'label' => 'Delete', 'group' => 'Interface'],
            ];
        foreach ($additionalPermissions as $permissions) {
            foreach ($permissions as $permission) {
                Permission::updateOrCreate([
                    "name" => $permission["name"],
                    "entity_id" => $permission["entity_id"] ?? null,
                ], array_merge($permission, ["slug" => Str::slug($permission["name"], "-"), "guard_name" => "web"]));
            }
        }
    }
}
