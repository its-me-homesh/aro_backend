<?php

namespace App\Services\Permission;

class PermissionTemplateService
{
    public function getDefaultPermissions($entityId)
    {
        return [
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
            ['name' => 'User Credentials Update', 'module' => 'Users', 'label' => 'Update', 'group' => 'Interface'], // done
            ['name' => 'User Credentials Update All', 'module' => 'Users', 'label' => 'Update', 'group' => 'Interface'], // done
            ['name' => 'Settings Edit', 'module' => 'Settings', 'label' => 'Settings', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Settings View', 'module' => 'Settings', 'label' => 'Settings', 'group' => 'Interface', 'entity_id' => $entityId],

            // Listings Permissions
            ['name' => 'Listings List', 'module' => 'Listings', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings List All', 'module' => 'Listings', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings View', 'module' => 'Listings', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings View All', 'module' => 'Listings', 'label' => 'View All', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings Create', 'module' => 'Listings', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Edit', 'module' => 'Listings', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Edit All', 'module' => 'Listings', 'label' => 'Edit All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete', 'module' => 'Listings', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete All', 'module' => 'Listings', 'label' => 'Delete All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Notes', 'module' => 'Listings', 'label' => 'Notes', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Notes All', 'module' => 'Listings', 'label' => 'Notes All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings User History', 'module' => 'Listings', 'label' => 'User History', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings User History All', 'module' => 'Listings', 'label' => 'User History All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Status History', 'module' => 'Listings', 'label' => 'Status History', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Status History All', 'module' => 'Listings', 'label' => 'Status History All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Activity Logs', 'module' => 'Listings', 'label' => 'Activity Logs', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Activity Logs All', 'module' => 'Listings', 'label' => 'Activity Logs Al', 'group' => 'Interface', 'entity_id' => $entityId], //done

            ['name' => 'Listings Documents', 'module' => 'Listings', 'label' => 'Documents', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Documents All', 'module' => 'Listings', 'label' => 'Documents All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Floor Plans', 'module' => 'Listings', 'label' => 'Floor Plans', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Floor Plans All', 'module' => 'Listings', 'label' => 'Floor Plans All', 'group' => 'Interface', 'entity_id' => $entityId], // done
            ['name' => 'Listings Gallery', 'module' => 'Listings', 'label' => 'Gallery', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Gallery All', 'module' => 'Listings', 'label' => 'Gallery All', 'group' => 'Interface', 'entity_id' => $entityId], //done

            ['name' => 'Listings Add Documents', 'module' => 'Listings', 'label' => 'Add Documents', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Add Documents All', 'module' => 'Listings', 'label' => 'Add Documents All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Add Floor Plans', 'module' => 'Listings', 'label' => 'Add Floor Plans', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Add Floor Plans All', 'module' => 'Listings', 'label' => 'Add Floor Plans All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Add Gallery', 'module' => 'Listings', 'label' => 'Add Gallery', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Add Gallery All', 'module' => 'Listings', 'label' => 'Add Gallery All', 'group' => 'Interface', 'entity_id' => $entityId], //done

            ['name' => 'Listings Edit Gallery', 'module' => 'Listings', 'label' => 'Edit Gallery', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Edit Gallery All', 'module' => 'Listings', 'label' => 'Edit Gallery All', 'group' => 'Interface', 'entity_id' => $entityId], //done

            ['name' => 'Listings Delete Documents', 'module' => 'Listings', 'label' => 'Delete Documents', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete Documents All', 'module' => 'Listings', 'label' => 'Delete Documents All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete Floor Plans', 'module' => 'Listings', 'label' => 'Delete Floor Plan', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete Floor Plans All', 'module' => 'Listings', 'label' => 'Delete Floor Plan All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete Gallery', 'module' => 'Listings', 'label' => 'Delete Gallery', 'group' => 'Interface', 'entity_id' => $entityId], //done
            ['name' => 'Listings Delete Gallery All', 'module' => 'Listings', 'label' => 'Delete Gallery All', 'group' => 'Interface', 'entity_id' => $entityId], //done
            
            ['name' => 'Listings Publish', 'module' => 'Listings', 'label' => 'Publish', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings Unpublish', 'module' => 'Listings', 'label' => 'Unpublish', 'group' => 'Interface', 'entity_id' => $entityId],

            ['name' => 'Listings Approve', 'module' => 'Listings', 'label' => 'Approve', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings Reject', 'module' => 'Listings', 'label' => 'Reject', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings Archive', 'module' => 'Listings', 'label' => 'Archive', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Listings Unarchive', 'module' => 'Listings', 'label' => 'Unarchive', 'group' => 'Interface', 'entity_id' => $entityId],

            // User Permissions
            ['name' => 'Users View', 'module' => 'Users', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users View All', 'module' => 'Users', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users Create', 'module' => 'Users', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users List', 'module' => 'Users', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users List All', 'module' => 'Users', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users Edit', 'module' => 'Users', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users Edit All', 'module' => 'Users', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Users Delete', 'module' => 'Users', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entityId],

            // Leads Permissions
            ['name' => 'Leads List', 'module' => 'Leads', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads List All', 'module' => 'Leads', 'label' => 'List', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads View', 'module' => 'Leads', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads View All', 'module' => 'Leads', 'label' => 'View', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Create', 'module' => 'Leads', 'label' => 'Create', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Edit', 'module' => 'Leads', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Edit All', 'module' => 'Leads', 'label' => 'Edit', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Delete', 'module' => 'Leads', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Delete All', 'module' => 'Leads', 'label' => 'Delete', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads Notes', 'module' => 'Leads', 'label' => 'Notes', 'group' => 'Interface', 'entity_id' => $entityId],
            ['name' => 'Leads All Notes', 'module' => 'Leads', 'label' => 'All Notes', 'group' => 'Interface', 'entity_id' => $entityId],

            ['name' => 'Projects View', 'module' => 'Projects', 'label' => 'View', 'group' => 'Interface'],
            ['name' => 'Projects Create', 'module' => 'Projects', 'label' => 'Create', 'group' => 'Interface'],
            ['name' => 'Projects List', 'module' => 'Projects', 'label' => 'List', 'group' => 'Interface'],
            ['name' => 'Projects Edit', 'module' => 'Projects', 'label' => 'Edit', 'group' => 'Interface'],
            ['name' => 'Projects Delete', 'module' => 'Projects', 'label' => 'Delete', 'group' => 'Interface'],

            ['name' => 'Developers View', 'module' => 'Developers', 'label' => 'View', 'group' => 'Interface'],
            ['name' => 'Developers Create', 'module' => 'Developers', 'label' => 'Create', 'group' => 'Interface'],
            ['name' => 'Developers List', 'module' => 'Developers', 'label' => 'List', 'group' => 'Interface'],
            ['name' => 'Developers Edit', 'module' => 'Developers', 'label' => 'Edit', 'group' => 'Interface'],
            ['name' => 'Developers Delete', 'module' => 'Developers', 'label' => 'Delete', 'group' => 'Interface'],

            // Entities
            ['name' => 'Entities View', 'module' => 'Entities', 'label' => 'View', 'group' => 'Interface'],
            ['name' => 'Entities Create', 'module' => 'Entities', 'label' => 'Create', 'group' => 'Interface'],
            ['name' => 'Entities List', 'module' => 'Entities', 'label' => 'List', 'group' => 'Interface'],
            ['name' => 'Entities Edit', 'module' => 'Entities', 'label' => 'Edit', 'group' => 'Interface'],
            ['name' => 'Entities Delete', 'module' => 'Entities', 'label' => 'Delete', 'group' => 'Interface'],

        ];
    }
}