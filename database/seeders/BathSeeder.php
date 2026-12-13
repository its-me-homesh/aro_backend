<?php

namespace Database\Seeders;

use App\Models\Bath;
use App\Models\Portal;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BathSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $portals = Portal::all();
        $metaArray = [];
        for ($i = 0; $i <= 20; $i++) {

            $bathName = $i == 0 ? "NA" : $i;
            foreach ($portals as $portal) {
                $metaArray[] = [
                    'name' => $portal->name,
                    'value' => $bathName,
                ];
            }
            Bath::updateOrCreate(
                ['name' => $bathName], // Unique identifier to find the record
                [
                    'name' => $bathName,
                    'slug' => Str::slug($bathName),
                    'description' => 'Description for bath ' . $i,
                    'color_code' => '#000000',
                    'icon' => 'fa-bath',
                    'badge' => 'badge',
                    'display_order' => $i,
                    'active' => true,
                    'meta' => json_encode($metaArray),
                    'created_by_id' => 1,
                    'updated_by_id' => 1,
                    'deleted_by_id' => null,
                ]
            );
            $metaArray = [];
        }
    }
}
