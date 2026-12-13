<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ViewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $views = [
            'Beach View' => 'Beach View',
            'Burj Al Arab View' => 'Burj Al Arab View',
            'Burj Khalifa View' => 'Burj Khalifa View',
            'City View' => 'City View',
            'Community View' => 'Community View',
            'Countryside View' => 'Countryside View',
            'Creek View' => 'Creek View',
            'Canal View' => 'Canal View',
            'DIFC View' => 'DIFC View',
            'Dubai Eye View' => 'Dubai Eye View',
            'Dubai Fountain View' => 'Dubai Fountain View',
            'Downtown Dubai View' => 'Downtown Dubai View',
            'Garden View' => 'Garden View',
            'Golf Course View' => 'Golf Course View',
            'Island View' => 'Island View',
            'Lake View' => 'Lake View',
            'Marina View' => 'Marina View',
            'Palm Jumeirah View' => 'Palm Jumeirah View',
            'Park View' => 'Park View',
            'Pool View' => 'Pool View',
            'Sea View' => 'Sea View',
            'Skyline View' => 'Skyline View',
            'Sunrise View' => 'Sunrise View',
            'Sunset View' => 'Sunset View',
            'Waterfront View' => 'Waterfront View',
        ];
        $counter = 0;
        foreach ($views as $viewName => $viewDescription) {
            DB::table('views')->updateOrInsert([
                'name' => $viewName,
            ], [
                'uuid' => Str::uuid(),
                'name' => $viewName,
                'slug' => Str::slug($viewName),
                'display_order' => $counter += 10,
                'description' => $viewDescription,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
