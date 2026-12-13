<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Medium;
class MediumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $media = [
            [
                'name' => 'Call',
                'description' => 'Contact via phone call',
                'color_code' => '#007bff',
                'icon' => 'fas fa-phone',
            ],
            [
                'name' => 'Email',
                'description' => 'Contact via email',
                'color_code' => '#28a745',
                'icon' => 'fas fa-envelope',
            ],
            [
                'name' => 'WhatsApp',
                'description' => 'Contact via WhatsApp',
                'color_code' => '#25d366',
                'icon' => 'fab fa-whatsapp',
            ],
            [
                'name' => 'Website',
                'description' => 'Contact via website',
                'color_code' => '#6c757d',
                'icon' => 'fas fa-globe',
            ],
            [
                'name' => 'SMS',
                'description' => 'Contact via SMS',
                'color_code' => '#ffc107',
                'icon' => 'fas fa-sms',
            ],
        ];

        foreach ($media as $medium) {
            Medium::updateOrCreate(
                [
                    'name' => $medium['name'], // Matching criteria
                    'model' => \App\Models\Contact::class, // Matching criteria
                ],
                [
                    'uuid' => Str::uuid(),
                    'slug' => Str::slug($medium['name']),
                    'description' => $medium['description'],
                    'color_code' => $medium['color_code'],
                    'icon' => $medium['icon'],
                    'display_order' => DB::table('mediums')->max('display_order') + 1,
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
        foreach ($media as $medium) {
            Medium::updateOrCreate(
                [
                    'name' => $medium['name'], // Matching criteria
                    'model' => \App\Models\Lead::class, // Matching criteria
                ],
                [
                    'uuid' => Str::uuid(),
                    'slug' => Str::slug($medium['name']) . rand(0, 9999),
                    'description' => $medium['description'],
                    'color_code' => $medium['color_code'],
                    'icon' => $medium['icon'],
                    'display_order' => DB::table('mediums')->max('display_order') + 1,
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
