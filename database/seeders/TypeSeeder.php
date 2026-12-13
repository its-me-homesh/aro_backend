<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Type;

class TypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Landlord',
                'description' => 'Property owner who rents out their property',
                'color_code' => '#e11d48',
                'icon' => 'fas fa-user-tie',
                'model' => "App\Models\Contact",
            ],
            [
                'name' => 'Seller',
                'description' => 'Property owner who wants to sell their property',
                'color_code' => '#14b8a6',
                'icon' => 'fas fa-handshake',
                'model' => "App\Models\Contact",
            ],
            [
                'name' => 'Buyer',
                'description' => 'Person interested in buying a property',
                'color_code' => '#8b5cf6',
                'icon' => 'fas fa-user-plus',
                'model' => "App\Models\Contact",
            ],
            [
                'name' => 'Investor',
                'description' => 'Person interested in investing in properties',
                'color_code' => '#f97316',
                'icon' => 'fas fa-chart-line',
                'model' => "App\Models\Contact",
            ],
            [
                'name' => 'Agency',
                'description' => 'Real estate agency',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Contact",
            ],
            [
                'name' => 'Buyer',
                'description' => 'Person interested in buying a property',
                'color_code' => '#8b5cf6',
                'icon' => 'fas fa-user-plus',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Tenant',
                'description' => 'Property owner who rents out their property',
                'color_code' => '#e11d48',
                'icon' => 'fas fa-user-tie',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Landlord',
                'description' => 'Property owner who rents out their property',
                'color_code' => '#e11d48',
                'icon' => 'fas fa-user-tie',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Agent',
                'description' => 'Property owner who wants to sell their property',
                'color_code' => '#14b8a6',
                'icon' => 'fas fa-handshake',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Seller',
                'description' => 'Seller',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Agency',
                'description' => 'Agency',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Lead",
            ],
            [
                'name' => 'Private',
                'description' => 'Residential',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Amenity",
            ],
            [
                'name' => 'Commercial',
                'description' => 'Commercial',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Amenity",
            ],
            [
                'name' => 'Residential',
                'description' => 'Residential',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Category",
            ],
            [
                'name' => 'Commercial',
                'description' => 'Commercial',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Category",
            ],
            [
                'name' => 'Image',
                'description' => 'Image',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Media",
            ],
            [
                'name' => 'Document',
                'description' => 'Document',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Media",
            ],
            [
                'name' => 'Floor Plan',
                'description' => 'Floor Plan',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'model' => "App\Models\Media",
            ],
        ];

        foreach ($types as $type) {
            Type::updateOrCreate(
                [
                    'name' => $type['name'],
                    'model' => $type['model'],
                ],
                [
                    'model' => $type['model'],
                    'slug' => Str::slug($type['name']) . uniqid(),
                    'description' => $type['description'],
                    'color_code' => $type['color_code'],
                    'icon' => $type['icon'],
                    'display_order' => DB::table('types')->max('display_order') + 1,
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }



        $location_types = [
            [
                'name' => 'Country',
                'description' => 'Country',
                'color_code' => '#e11d48',
                'icon' => 'fas fa-user-tie',
                'display_order' => 10,
            ],
            [
                'name' => 'Region',
                'description' => 'Emirate / Province',
                'color_code' => '#e11d48',
                'icon' => 'fas fa-user-tie',
                'display_order' => 20,
            ],
            [
                'name' => 'Community',
                'description' => 'District / Zone',
                'color_code' => '#14b8a6',
                'icon' => 'fas fa-handshake',
                'display_order' => 30,
            ],
            [
                'name' => 'Subcommunity',
                'description' => 'Sector" / "Neighborhood',
                'color_code' => '#8b5cf6',
                'icon' => 'fas fa-user-plus',
                'display_order' => 40,
            ],
            [
                'name' => 'Cluster',
                'description' => 'Area" / Block',
                'color_code' => '#f97316',
                'icon' => 'fas fa-chart-line',
                'display_order' => 50,
            ],
            [
                'name' => 'Complex/Development',
                'description' => 'Project / Estate',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'display_order' => 60,
            ],
            [
                'name' => 'Building/Tower',
                'description' => 'Edifice / Structure',
                'color_code' => '#64748b',
                'icon' => 'fas fa-building',
                'display_order' => 70,
            ],
        ];

        foreach ($location_types as $type) {
           Type::updateOrCreate(
                [
                    'name' => $type['name'],
                    'model' => "App\Models\Location",
                ], // Unique identifier to find the record

                [
                    'slug' => Str::slug($type['name']) . uniqid(),
                    'description' => $type['description'],
                    'color_code' => $type['color_code'],
                    'model' => "App\Models\Location",
                    'icon' => $type['icon'],
                    'display_order' => DB::table('types')->max('display_order') + 1,
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }


        $leadParentTypes = [
            "Buyer" => [
                "Investor",
                "End User"
            ],
            "Agent" => [
                "With Buyer",
                "With Investor",
                "With Tenant"
            ]
        ];

        foreach ($leadParentTypes as $parent => $types) {
            $parentType = Type::where('name', $parent)->where('model', "App\Models\Lead")->first();
            foreach ($types as $type) {
                Type::updateOrCreate(
                    [
                        'name' => $type,
                        'model' => "App\Models\Lead",
                    ],

                    [
                        'slug' => Str::slug($type) . uniqid(),
                        'description' => $type,
                        'parent_id' => $parentType?->id,
                        'color_code' => null,
                        'model' => "App\Models\Lead",
                        'icon' => null,
                        'display_order' => DB::table('types')->max('display_order') + 1,
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
