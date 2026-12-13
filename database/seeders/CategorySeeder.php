<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\{
    Category,
    Portal,
    Type
};


class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $residentialType = Type::where('name', "Residential")->where('model', \App\Models\Category::class)->first();
        $commercialType = Type::where('name', "Commercial")->where('model', \App\Models\Category::class)->first();
        $property_categories = [
            ['name' => 'Apartment', 'slug' => 'apartment', 'type_id' => $residentialType?->id],
            ['name' => 'Villa', 'slug' => 'villa', 'type_id' => $residentialType?->id],
            ['name' => 'Townhouse', 'slug' => 'townhouse', 'type_id' => $residentialType?->id],
            ['name' => 'Penthouse', 'slug' => 'penthouse', 'type_id' => $residentialType?->id],
            ['name' => 'Compound', 'slug' => 'compound', 'type_id' => $residentialType?->id],
            ['name' => 'Duplex', 'slug' => 'duplex', 'type_id' => $residentialType?->id],
            ['name' => 'Bungalow', 'slug' => 'bungalow', 'type_id' => $residentialType?->id],
            ['name' => 'Full Floor', 'slug' => 'full-floor', 'type_id' => $residentialType?->id],
            ['name' => 'Office', 'slug' => 'office', 'type_id' => $commercialType?->id],
            ['name' => 'Retail', 'slug' => 'retail', 'type_id' => $commercialType?->id],
            ['name' => 'Hotel Apartment', 'slug' => 'hotel-apartment', 'type_id' => $residentialType?->id],
            ['name' => 'Warehouse', 'slug' => 'warehouse', 'type_id' => $commercialType?->id],
            ['name' => 'Land Commercial', 'slug' => 'land-commercial', 'type_id' => $commercialType?->id],
            ['name' => 'Land Residential', 'slug' => 'land-residential', 'type_id' => $residentialType?->id],
            ['name' => 'Mixed Use Land', 'slug' => 'mix-use-land', 'type_id' => $commercialType?->id],
        ];

        $counter = 10;
        $portals = Portal::all();
        $metaArray = [];
        foreach ($property_categories as $category) {
            foreach ($portals as $portal) {
                $metaArray[] = [
                    'name' => $portal->name,
                    'value' => $category['name']
                ];
            }
            // Create or update the category
            $data = Category::updateOrCreate(
                ['name' => $category['name']],
                [
                    'slug' => $category['slug'],
                    'model' => 'App\Models\Listing',
                    'description' => 'This is a category description',
                    'color_code' => '#000000',
                    'display_order' => $counter,
                    'active' => true,
                    'meta' => json_encode($metaArray),
                    'type_id' => $category['type_id'],
                    'created_by_id' => 1,
                    'updated_by_id' => 1,
                    'deleted_by_id' => 1,
                ]
            );
            $metaArray = [];
            $counter += 10;
        }
    }
}
