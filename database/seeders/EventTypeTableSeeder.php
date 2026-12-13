<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventTypeTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $event_types = [
            [
                'name' => 'Lead Created',
                'description' => 'Lead Created',
                'color_code' => '#007bff',
                'icon' => 'tabler-alarm',
                'badge' => 'bg-info'
            ],
            [
                'name' => 'Follow-up',
                'description' => 'Follow-up',
                'color_code' => '#007bff',
                'icon' => 'tabler-alarm',
                'badge' => 'bg-info'
            ],
            [
                'name' => 'Meeting',
                'description' => 'Contact via email',
                'color_code' => '#28a745',
                'icon' => 'tabler-users',
                'badge' => 'bg-warning'
            ],
            [
                'name' => 'Viewing',
                'description' => 'Viewing',
                'color_code' => '#25d366',
                'icon' => 'fab fa-whatsapp',
            ],
            [
                'name' => 'Task',
                'description' => 'Task',
                'color_code' => '#25d366',
                'icon' => 'tabler-message',
                'badge' => 'bg-primary'
            ],
            [
                'name' => 'Leave',
                'description' => 'Contact via website',
                'color_code' => '#6c757d',
                'icon' => 'fas fa-globe',
            ],
            [
                'name' => 'Vacation',
                'description' => 'Contact via SMS',
                'color_code' => '#ffc107',
                'icon' => 'fas fa-sms',
            ],

            [
                'name' => 'Other',
                'description' => 'Contact via SMS',
                'color_code' => '#ffc107',
                'icon' => 'fas fa-sms',
            ],
        ];

        foreach ($event_types as $event_type) {
            DB::table('types')->insert([
                'name' => $event_type['name'],
                'uuid' => Str::uuid(),
                'slug' => Str::slug($event_type['name']),
                'model' => 'App\Models\Event',
                'description' => $event_type['description'],
                'color_code' => $event_type['color_code'],
                'icon' => $event_type['icon'],
                'badge' => $event_type['badge'] ?? null,
                'display_order' => DB::table('types')->max('display_order') + 1,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
