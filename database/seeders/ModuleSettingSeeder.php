<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class ModuleSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userViewPermissions = [
            'Users Advance Filter Level 1',
            'Users Advance Filter Level 2',
            'Users Advance Filter Level 3'
        ];
        $permissions = Permission::whereIn('name', $userViewPermissions)->get();
        $moduleSettings = [];
        foreach ($permissions as $permission) {
            $moduleSettings[] =
                [
                    "module_id" => 1,
                    "permission_id" => $permission->id,
                    'columns_data' => [
                        [
                            'title' => 'First Name',
                            'key' => 'first_name',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Last Name',
                            'key' => 'last_name',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Name',
                            'key' => 'name',
                            'hidden' => false,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Email',
                            'key' => 'email',
                            'hidden' => false,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Mobile',
                            'key' => 'mobile',
                            'hidden' => false,
                            'sortable' => true,
                        ],

                        [
                            'title' => 'Manager',
                            'key' => 'parent_id',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Roles',
                            'key' => 'roles',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Country',
                            'key' => 'country_id',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Active',
                            'key' => 'active',
                            'hidden' => false,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Created At',
                            'key' => 'created_at',
                            'hidden' => false,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Created By',
                            'key' => 'created_by_id',
                            'hidden' => false,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Updated At',
                            'key' => 'updated_at',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Updated By',
                            'key' => 'updated_by_id',
                            'hidden' => true,
                            'sortable' => true,
                        ],
                        [
                            'title' => 'Actions',
                            'key' => 'actions',
                            'hidden' => false,
                            'sortable' => false,
                        ],
                    ],
                    "required_fields_data" => [
                        "first_name",
                        "last_name",
                        "email",
                        "mobile",
                        "parent_id",
                        "roles",
                        "active",
                    ],
                    "filters_data" => [
                        [
                            "field" => "first_name",
                            "title" => "First Name",
                            "type" => "text",
                            "operators" => [
                                ["value" => '$eq', "title" => "Equal To"],
                                ["value" => '$eqc', "title" => "Equal To Case Sensitive"],
                                ["value" => '$neq', "title" => "Not Equal To"],
                                ["value" => '$contains', "title" => "Contains"],
                                ["value" => '$notContains', "title" => "Does Not Contain"],
                                ["value" => '$containsc', "title" => "Contains Case Sensitive"],
                                ["value" => '$notContainsc', "title" => "Not Contains Case Sensitive"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                                ["value" => '$startsWith', "title" => "Starts With"],
                                ["value" => '$startsWithc', "title" => "Starts With Case Sensitive"],
                                ["value" => '$endsWith', "title" => "Ends With"],
                                ["value" => '$endsWithc', "title" => "Ends With Case Sensitive"]
                            ],
                            "selected_operator" => '$contains',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "last_name",
                            "title" => "Last Name",
                            "type" => "text",
                            "operators" => [
                                ["value" => '$eq', "title" => "Equal To"],
                                ["value" => '$eqc', "title" => "Equal To Case Sensitive"],
                                ["value" => '$neq', "title" => "Not Equal To"],
                                ["value" => '$contains', "title" => "Contains"],
                                ["value" => '$notContains', "title" => "Does Not Contain"],
                                ["value" => '$containsc', "title" => "Contains Case Sensitive"],
                                ["value" => '$notContainsc', "title" => "Not Contains Case Sensitive"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                                ["value" => '$startsWith', "title" => "Starts With"],
                                ["value" => '$startsWithc', "title" => "Starts With Case Sensitive"],
                                ["value" => '$endsWith', "title" => "Ends With"],
                                ["value" => '$endsWithc', "title" => "Ends With Case Sensitive"]
                            ],
                            "selected_operator" => '$contains',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "name",
                            "title" => "Name",
                            "type" => "text",
                            "operators" => [
                                ["value" => '$eq', "title" => "Equal To"],
                                ["value" => '$eqc', "title" => "Equal To Case Sensitive"],
                                ["value" => '$neq', "title" => "Not Equal To"],
                                ["value" => '$contains', "title" => "Contains"],
                                ["value" => '$notContains', "title" => "Does Not Contain"],
                                ["value" => '$containsc', "title" => "Contains Case Sensitive"],
                                ["value" => '$notContainsc', "title" => "Not Contains Case Sensitive"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                                ["value" => '$startsWith', "title" => "Starts With"],
                                ["value" => '$startsWithc', "title" => "Starts With Case Sensitive"],
                                ["value" => '$endsWith', "title" => "Ends With"],
                                ["value" => '$endsWithc', "title" => "Ends With Case Sensitive"]
                            ],
                            "selected_operator" => '$contains',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "email",
                            "title" => "Email",
                            "type" => "text",
                            "operators" => [
                                ["value" => '$eq', "title" => "Equal To"],
                                ["value" => '$eqc', "title" => "Equal To Case Sensitive"],
                                ["value" => '$neq', "title" => "Not Equal To"],
                                ["value" => '$contains', "title" => "Contains"],
                                ["value" => '$notContains', "title" => "Does Not Contain"],
                                ["value" => '$containsc', "title" => "Contains Case Sensitive"],
                                ["value" => '$notContainsc', "title" => "Not Contains Case Sensitive"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                                ["value" => '$startsWith', "title" => "Starts With"],
                                ["value" => '$startsWithc', "title" => "Starts With Case Sensitive"],
                                ["value" => '$endsWith', "title" => "Ends With"],
                                ["value" => '$endsWithc', "title" => "Ends With Case Sensitive"]
                            ],
                            "selected_operator" => '$contains',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "roles",
                            "title" => "Role",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/roles",
                            "accepts" => null,
                        ],
                        [
                            "field" => "parent",
                            "title" => "Manager",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name", "thumbnail" => "thumbnail_image_path"],
                            "url" => "/ajax/users",
                            "accepts" => null,
                        ],
                        [
                            "field" => "active",
                            "title" => "Active",
                            "type" => "switch",
                            "operators" => [
                                ["value" => '$eq', "title" => "Equal To"],
                                ["value" => '$neq', "title" => "Not Equal To"],
                            ],
                            "selected_operator" => '$eq',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "createdBy",
                            "title" => "Created By",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/users",
                            "accepts" => null,
                        ],
                        [
                            "field" => "updatedBy",
                            "title" => "Updated By",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/users",
                            "accepts" => null,
                        ],
                        [
                            "field" => "created_at",
                            "title" => "Created At",
                            "type" => "datetime",
                            "operators" => [
                                ["value" => '$eqDate', "title" => "Equal To"],
                                ["value" => '$neqDate', "title" => "Not Equal To"],
                                ["value" => '$gt', "title" => "Greater Than"],
                                ["value" => '$gte', "title" => "Greater Than or Equal To"],
                                ["value" => '$lt', "title" => "Less Than"],
                                ["value" => '$lte', "title" => "Less Than or Equal To"],
                                ["value" => '$between', "title" => "Between"],
                            ],
                            "selected_operator" => '$between',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "updated_at",
                            "title" => "Updated At",
                            "type" => "datetime",
                            "operators" => [
                                ["value" => '$eqDate', "title" => "Equal To"],
                                ["value" => '$neqDate', "title" => "Not Equal To"],
                                ["value" => '$gt', "title" => "Greater Than"],
                                ["value" => '$gte', "title" => "Greater Than or Equal To"],
                                ["value" => '$lt', "title" => "Less Than"],
                                ["value" => '$lte', "title" => "Less Than or Equal To"],
                                ["value" => '$between', "title" => "Between"],
                            ],
                            "selected_operator" => '$between',
                            "params" => null,
                            "url" => null,
                            "accepts" => null,
                        ],
                        [
                            "field" => "nationality",
                            "title" => "Nationality",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/countries",
                            "accepts" => null,
                        ],
                        [
                            "field" => "country",
                            "title" => "Country",
                            "filterOptions" => [],
                            "type" => "multiselect",
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/countries",
                            "accepts" => null,
                        ],
                        [
                            "field" => "state",
                            "type" => "multiselect",
                            "title" => "State",
                            "filterOptions" => [],
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/states",
                            "accepts" => ["country_id"],
                        ],
                        [
                            "field" => "city",
                            "type" => "multiselect",
                            "title" => "City",
                            "filterOptions" => [],
                            "operators" => [
                                ["value" => '$in', "title" => "In"],
                                ["value" => '$notIn', "title" => "Not In"],
                                ["value" => '$null', "title" => "Is Empty"],
                                ["value" => '$notNull', "title" => "Is Not Empty"],
                            ],
                            "selected_operator" => '$in',
                            "params" => ["value" => "id", "title" => "name"],
                            "url" => "/ajax/cities",
                            "accepts" => ["state_id"],
                        ],
                    ],
                    "group" => "Users",
                ];
        }


        foreach ($moduleSettings as $setting) {
            DB::table("module_settings")->insert([
                "module_id" => null,
                "permission_id" => $setting["permission_id"],
                "active" => true,
                "created_by_id" => 1,
                "updated_by_id" => 1,
            ]);
        }
    }
}
