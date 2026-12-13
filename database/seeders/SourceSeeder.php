<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sources = [
            [
                'name' => 'Agent',
                'description' => 'Real estate listings from Agent',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Agent External',
                'description' => 'Real estate listings from Agent External',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Agent Internal',
                'description' => 'Real estate listings from Agent Internal',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Business Card',
                'description' => 'Real estate listings from Business Card',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Client referral',
                'description' => 'Real estate listings from Client referral',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Cold Call',
                'description' => 'Real estate listings from Cold Call',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Company Email',
                'description' => 'Real estate listings from Company Email',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Database',
                'description' => 'Real estate listings from Database',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Developer',
                'description' => 'Real estate listings from Developer',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Direct Call',
                'description' => 'Real estate listings from Direct Call',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Direct Client',
                'description' => 'Real estate listings from Direct Client',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Email campaign',
                'description' => 'Real estate listings from Email campaign',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Event',
                'description' => 'Real estate listings from Event',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Existing client',
                'description' => 'Real estate listings from Existing client',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Facebook',
                'description' => 'Real estate listings from Facebook',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Friend or Relative',
                'description' => 'Real estate listings from Friend or Relative',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Google',
                'description' => 'Real estate listings from Google',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Gulf News',
                'description' => 'Real estate listings from Gulf News',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Instagram',
                'description' => 'Real estate listings from Instagram',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'JustProperty',
                'description' => 'Real estate listings from JustProperty',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'lookup.ae',
                'description' => 'Real estate listings from lookup.ae',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Landing Page',
                'description' => 'Real estate listings from Landing Page',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Magazine',
                'description' => 'Real estate listings from Magazine',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Newsletter',
                'description' => 'Real estate listings from Newsletter',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Newspaper advert',
                'description' => 'Real estate listings from Newspaper advert',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Online Campaign',
                'description' => 'Real estate listings from Online Campaign',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Open House',
                'description' => 'Real estate listings from Open House',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Personal Referral',
                'description' => 'Real estate listings from Personal Referral',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Referral',
                'description' => 'Real estate listings from Referral',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Roadshow',
                'description' => 'Real estate listings from Roadshow',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Search Engine',
                'description' => 'Real estate listings from Search Engine',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Signboard',
                'description' => 'Real estate listings from Signboard',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'SMS campaign',
                'description' => 'Real estate listings from SMS campaign',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Social media Campaign',
                'description' => 'Real estate listings from Social media Campaign',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Twitter',
                'description' => 'Real estate listings from Twitter',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Walk-in ',
                'description' => 'Real estate listings from Walk-in ',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Website',
                'description' => 'Real estate listings from Website',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Whatsapp',
                'description' => 'Real estate listings from Whatsapp',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Word of Mouth',
                'description' => 'Real estate listings from Word of Mouth',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Youtube',
                'description' => 'Real estate listings from Youtube',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Other',
                'description' => 'Real estate listings from Other',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Online',
                'description' => 'Real estate listings from Online',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Zoom Property',
                'description' => 'Real estate listings from Zoom Property',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'Call',
                'description' => 'Real estate listings from Call - Unspecified',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'ARO',
                'description' => 'ARO CRM',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ],
            [
                'name' => 'AX CAPITAL',
                'description' => 'Real estate listings from AX CAPITAL',
                'color_code' => '#3b82f6',
                'icon' => 'fas fa-circle'
            ]
        ];

        foreach ($sources as $source) {
            DB::table('sources')->updateOrInsert([
                'name' => $source['name'],
                'model' => \App\Models\Contact::class,
            ], [
                'uuid' => Str::uuid(),
                'name' => $source['name'],
                'model' => \App\Models\Contact::class,
                'slug' => Str::slug($source['name']) . rand(0, 9999),
                'description' => $source['description'],
                'color_code' => $source['color_code'],
                'icon' => $source['icon'],
                'display_order' => DB::table('sources')->max('display_order') + 1,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('sources')->updateOrInsert([
                'name' => $source['name'],
                'model' => \App\Models\Lead::class,
            ], [
                'uuid' => Str::uuid(),
                'name' => $source['name'],
                'model' => \App\Models\Lead::class,
                'slug' => Str::slug($source['name']) . rand(0, 9999),
                'description' => $source['description'],
                'color_code' => $source['color_code'],
                'icon' => $source['icon'],
                'display_order' => DB::table('sources')->max('display_order') + 1,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
