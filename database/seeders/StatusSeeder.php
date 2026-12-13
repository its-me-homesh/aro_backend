<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Status;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            [
                'name' => 'New',
                'model' => \App\Models\Lead::class,
                'icon' => 'tabler-circle-plus',
                'color_code' => '#3B82F6', // blue
            ],
            [
                'name' => 'In Progress',
                'model' => \App\Models\Lead::class,
                'icon' => 'tabler-progress',
                'color_code' => '#6366F1', // indigo
            ],
            [
                'name' => 'No Answer',
                'model' => \App\Models\Lead::class,
                'icon' => 'tabler-phone-off',
                'color_code' => '#9CA3AF', // gray
            ],
            [
                'name' => 'Contacted',
                'model' => \App\Models\Lead::class,
                'icon' => 'tabler-phone-call',
                'color_code' => '#06B6D4', // cyan
            ],
            [
                'name' => 'Options Sent',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-send',
                'color_code' => '#0EA5E9', // sky
            ],
            [
                'name' => 'Meeting',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-calendar-event',
                'color_code' => '#8B5CF6', // violet
            ],
            [
                'name' => 'Warm',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-temperature',
                'color_code' => '#F59E0B', // amber
            ],
            [
                'name' => 'Hot',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-fire',
                'color_code' => '#EF4444', // red
            ],
            [
                'name' => 'Customer',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-user-check',
                'color_code' => '#10B981', // green
            ],
            [
                'name' => 'Complete Lead',
                'model'=> \App\Models\Lead::class,
                'icon' => 'tabler-circle-check',
                'color_code' => '#22C55E', // green
            ],

            // Project status
            [
                'name' => 'Announced / Coming Soon',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-megaphone',
                'color_code' => '#000000',
            ],

            [
                'name' => 'Pre-Launch / Soft Launch',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-rocket',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Launched',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-rocket',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Under Construction',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-building',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Construction Completed',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-building-skyscraper',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Handover / Ready for Handover',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-handshake',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Delayed',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-clock-pause',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Completed',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-circle-check',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Cancelled',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-circle-x',
                'color_code' => '#000000',
            ],
            [
                'name' => 'Sold Out',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-package',
                'color_code' => '#000000',
            ],
            [
                'name' => 'On Hold',
                'model'=> \App\Models\Project::class,
                'icon' => 'tabler-pause',
                'color_code' => '#000000',
            ],

            // [
            //     'name' => 'Archived',
            //     'model' => \App\Models\Listing::class,
            //     'icon' => 'tabler-archive',
            //     'color_code' => '#6B7280', // gray
            // ],
            [
                'name' => 'Refused',
                'model' => \App\Models\Listing::class,
                'icon' => 'tabler-x-circle',
                'color_code' => '#EF4444', // red
            ],
            [
                'name' => 'Draft',
                'model' => \App\Models\Listing::class,
                'icon' => 'tabler-edit',
                'color_code' => '#9CA3AF', // light gray
            ],
            [
                'name' => 'Pending',
                'model' => \App\Models\Listing::class,
                'icon' => 'tabler-clock',
                'color_code' => '#F59E0B', // amber
            ],
            [
                'name' => 'Published',
                'model' => \App\Models\Listing::class,
                'icon' => 'tabler-eye',
                'color_code' => '#10B981', // green
            ],
            [
                'name' => 'Unpublished',
                'model' => \App\Models\Listing::class,
                'icon' => 'tabler-eye-off',
                'color_code' => '#6366F1', // indigo
            ],
            // [
            //     'name' => 'Unpublished Pending',
            //     'model' => \App\Models\Listing::class,
            //     'icon' => 'tabler-clock-pause',
            //     'color_code' => '#8B5CF6', // violet
            // ]        
        ];

        foreach ($statuses as $key =>$status) {
           
            // Create or update the category
            $data = Status::updateOrCreate(
                ['name' => $status['name'], 'model' => $status['model']],
                [
                    'model' => $status['model'],
                    'color_code' => $status['color_code'],
                    'icon' => $status['icon'],
                    'display_order' => $key +1,
                    'active' => true,
                    'created_by_id' => 1,
                    'updated_by_id' => 1,
                ]
            );
        }
    }
}
