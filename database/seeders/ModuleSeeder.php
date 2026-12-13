<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Module;
class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        {
            $modules = [
                'Users' => 'App\Models\User',
                'Entities' => 'App\Models\Entity',
                'Events' => 'App\Models\Event',
                'Leads' => 'App\Models\Lead',
                'Listings' => 'App\Models\Listing',
                'Locations' => 'App\Models\Location',
                'Contacts' => 'App\Models\Contact',
                'Permissions' => 'Spatie\Permission\Models\Permission',
                'ModuleSettings' => 'App\Models\ModuleSetting',
                'Modules' => 'App\Models\Module',
                'Beds' => 'App\Models\Bed',
                'Portals' => 'App\Models\Portal',
                'Departments' => 'App\Models\Department',
                'Baths' => 'App\Models\Bath',
                'Cities' => 'App\Models\City',
                'Countries' => 'App\Models\Country',
                'States' => 'App\Models\State',
                'Projects' => 'App\Models\Project',
                'Statuses' => 'App\Models\Status',
                'Sources' => 'App\Models\Source',
                'Mediums' => 'App\Models\Medium',
                'Media' => 'App\Models\Media',
                'Types' => 'App\Models\Type',
                'Categories' => 'App\Models\Category',
                'Occupancies' => 'App\Models\Occupancy',
                'Amenities' => 'App\Models\Amenity',
            ];
    
            foreach ($modules as $module => $model) {
                $module = Module::updateOrCreate([
                    'name' => $module,
                ], [
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'name' => $module,
                    'model' => $model,
                    'active' => true,
                ]);
            }
        }
    }
}
