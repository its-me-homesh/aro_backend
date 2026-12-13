<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\{
    Bed,
    Portal
};

class BedSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $portals = Portal::all();
        $metaArray = [];
        for ($i = 0; $i <= 20; $i++) {

            $bedName = $i == 0 ? "Studio" : $i;
            foreach ($portals as $portal) {
                $metaArray[] = [
                    'name' => $portal->name,
                    'value' => $bedName,
                ];
            }
            Bed::updateOrCreate(
                ['name' => $bedName], // Unique identifier to find the record
                [
                    'name' => $bedName,
                    'slug' => Str::slug($bedName),
                    'description' => 'Description for bed ' . $i,
                    'color_code' => '#000000',
                    'icon' => 'fa-bed',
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
