<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $portals = [
            [
                'name' => 'Property Finder',
                'description' => 'Real estate listings from Property Finder',
                'color_code' => '#10b981',
                'icon' => 'fas fa-search',
                'thumbnail_image_path' => "https://secondaryaxcrm.s3.eu-west-1.amazonaws.com/images/172648892820240916161528.png"
            ],
            [
                'name' => 'Bayut',
                'description' => 'Real estate listings from Bayut',
                'color_code' => '#ef4444',
                'icon' => 'fas fa-building',
                'thumbnail_image_path' => "https://secondaryaxcrm.s3.eu-west-1.amazonaws.com/images/172648900820240916161648.png"
            ],
            [
                'name' => 'Dubizzle',
                'description' => 'Real estate listings from Dubizzle',
                'color_code' => '#f59e0b',
                'icon' => 'fas fa-tag',
                'thumbnail_image_path' => "https://secondaryaxcrm.s3.eu-west-1.amazonaws.com/images/172648903220240916161712.png"
            ],
            [
                'name' => 'Website',
                'description' => 'Real estate listings from Website',
                'color_code' => '#f59e0b',
                'icon' => 'fas fa-tag',
            ],
        ];

        foreach ($portals as $portal) {
            DB::table('portals')->updateOrInsert([
                'name' => $portal['name'],
            ], [
                'uuid' => Str::uuid(),
                'name' => $portal['name'],
                'slug' => Str::slug($portal['name']),
                'description' => $portal['description'],
                'color_code' => $portal['color_code'],
                'thumbnail_image_path' => $portal['thumbnail_image_path'] ?? null,
                'icon' => $portal['icon'],
                'display_order' => DB::table('portals')->max('display_order') + 1,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $portals = DB::table('portals')->get();
    }
}
