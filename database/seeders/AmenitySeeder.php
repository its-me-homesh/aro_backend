<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\{
    Amenity,
    Portal,
    Type
};

class AmenitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $privateType = Type::where('name', "Private")->where('model', \App\Models\Amenity::class)->first();
        $commercialType = Type::where('name', "Commercial")->where('model', \App\Models\Amenity::class)->first();
        $privateAmenities = [
            'AC' => 'Central A/C & Heating',
            'BA' => 'Balcony',
            'BK' => 'Built-in Kitchen Appliances',
            'BL' => 'View of Landmark',
            'BW' => 'Built-in Wardrobes',
            'CP' => 'Covered Parking',
            'CS' => 'Concierge Service',
            'LB' => 'Lobby in Building',
            'MR' => "Maid's Room",
            'MS' => 'Maid Service',
            'PA' => 'Pets Allowed',
            'PG' => 'Private Garden',
            'PJ' => 'Private Jacuzzi',
            'PP' => 'Private Pool',
            'PY' => 'Private Gym',
            'VC' => 'Vastu-compliant',
            'SE' => 'Security',
            'SP' => 'Shared Pool',
            'SS' => 'Shared Spa',
            'ST' => 'Study',
            'SY' => 'Shared Gym',
            'VW' => 'View of Water',
            'WC' => 'Walk-in Closet',
            'CO' => "Children's Pool",
            'PR' => "Children's Play Area",
            'BR' => 'Barbecue Area',
        ];

        foreach ($privateAmenities as $code => $name) {
            $slug = Str::slug($name) . '-' . Str::uuid();
            DB::table('amenities')->updateOrInsert([
                'name' => $name,
                'type_id' => $privateType?->id,
            ], [
                'uuid' => Str::uuid(),
                'name' => $name,
                'type_id' => $privateType?->id,
                'slug' => Str::slug($slug),
                'description' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $commercialAmenities = [
            'CR' => 'Conference Room',
            'AN' => 'Available Networked',
            'DN' => 'Dining in building',
            'LB' => 'Lobby in Building',
            'SP' => 'Shared Pool',
            'PN' => 'Pantry',
            'SY' => 'Shared Gym',
            'MZ' => 'Mezzanine',
            'CP' => 'Covered Parking',
            'VC' => 'Vastu-compliant',
        ];

        foreach ($commercialAmenities as $code => $name) {
            $slug = Str::slug($name) . '-' . Str::uuid();
            DB::table('amenities')->updateOrInsert([
                'name' => $name,
                'type_id' => $commercialType?->id,
            ], [
                'uuid' => Str::uuid(),
                'name' => $name,
                'type_id' => $commercialType?->id,
                'slug' => Str::slug($slug),
                'description' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $features = array(
            array('title' => "Basement parking", 'type' => 'Features', 'image' => 'basement-parking', 'pf_type' => 'private', 'pf_code' => 'CP', 'db_code' => '', 'bayut_code' => 'Basement parking'),
            array('title' => "Broadband ready", 'type' => 'Features', 'image' => 'broadband', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'AN', 'bayut_code' => 'Broadband ready'),
            array('title' => "Built in wardrobes", 'type' => 'Features', 'image' => 'wardrobes', 'pf_type' => 'private', 'pf_code' => 'BW', 'db_code' => 'BW', 'bayut_code' => 'Built in wardrobes'),
            array('title' => "Carpets", 'type' => 'Features', 'image' => 'carpets', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Carpets'),
            array('title' => "Central air conditioning", 'type' => 'Features', 'image' => 'air-conditioning', 'pf_type' => 'private', 'pf_code' => 'AC', 'db_code' => 'AC', 'bayut_code' => 'Central air conditioning'),
            array('title' => "Central heating", 'type' => 'Features', 'image' => 'heating', 'pf_type' => 'private', 'pf_code' => 'AC', 'db_code' => 'BA', 'bayut_code' => 'Central heating'),
            array('title' => "Community View", 'type' => 'Features', 'image' => 'community-view', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Community View'),
            array('title' => "Covered parking", 'type' => 'Features', 'image' => 'parking', 'pf_type' => 'commercial', 'pf_code' => 'CP', 'db_code' => 'CP', 'bayut_code' => 'Covered parking'),
            array('title' => "Driver's Room", 'type' => 'Features', 'image' => 'maids-room', 'pf_type' => 'private', 'pf_code' => 'BK', 'db_code' => 'MS', 'bayut_code' => "Driver's Room"),
            array('title' => "Fully fitted kitchen", 'type' => 'Features', 'image' => 'kitchen', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'BK', 'bayut_code' => 'Fully fitted kitchen'),
            array('title' => "Gymnasium", 'type' => 'Features', 'image' => 'gymnasium', 'pf_type' => 'commercial', 'pf_code' => 'SY', 'db_code' => 'SY', 'bayut_code' => 'Gymnasium'),
            array('title' => "Intercom", 'type' => 'Features', 'image' => 'intercom', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Intercom'),
            array('title' => "Jacuzzi", 'type' => 'Features', 'image' => 'jacuzzi', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'PJ', 'bayut_code' => 'Jacuzzi'),
            array('title' => "Landscaped Garden", 'type' => 'Features', 'image' => 'garden', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'BL', 'bayut_code' => 'Landscaped Garden'),
            array('title' => "Laundry/washing room", 'type' => 'Features', 'image' => 'laundry', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Laundry/washing room'),
            array('title' => "Marble floors", 'type' => 'Features', 'image' => 'marble', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Marble floors'),
            array('title' => "On high floor", 'type' => 'Features', 'image' => 'high', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'On high floor'),
            array('title' => "On low floor", 'type' => 'Features', 'image' => 'low', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'On low floor'),
            array('title' => "On mid floor", 'type' => 'Features', 'image' => 'medium', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'On mid floor'),
            array('title' => "Part furnished", 'type' => 'Features', 'image' => 'part-furnished', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'PA', 'bayut_code' => 'Part furnished"'),
            array('title' => "Private garage", 'type' => 'Features', 'image' => 'private-garage', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Private garage'),
            array('title' => "Private swimming pool", 'type' => 'Features', 'image' => 'private-swimming-pool', 'pf_type' => 'private', 'pf_code' => 'PP', 'db_code' => 'PP', 'bayut_code' => 'Private swimming pool'),
            array('title' => "Satellite/Cable TV", 'type' => 'Features', 'image' => 'satellite', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Satellite/Cable TV"'),
            array('title' => "Sauna", 'type' => 'Features', 'image' => 'sauna', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Sauna'),
            array('title' => "Shared swimming pool", 'type' => 'Features', 'image' => 'shared-swimming-pool', 'pf_type' => 'commercial', 'pf_code' => 'SP', 'db_code' => 'SP', 'bayut_code' => 'Shared swimming pool'),
            array('title' => "Storage room", 'type' => 'Features', 'image' => 'storage-room', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Storage room'),
            array('title' => "Upgraded interior", 'type' => 'Features', 'image' => 'interior', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Upgraded interior'),
            array('title' => "View of gardens", 'type' => 'Features', 'image' => 'gardens-view', 'pf_type' => 'private', 'pf_code' => 'BL', 'db_code' => '', 'bayut_code' => 'View of gardens'),
            array('title' => "View of golf course", 'type' => 'Features', 'image' => 'golf-course', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'View of golf course'),
            array('title' => "View of parkland", 'type' => 'Features', 'image' => 'parkland', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'VL', 'bayut_code' => 'View of parkland'),
            array('title' => "View of sea/water", 'type' => 'Features', 'image' => 'sea-view', 'pf_type' => 'private', 'pf_code' => 'VW', 'db_code' => 'VW', 'bayut_code' => 'View of sea/water'),
            array('title' => "24 hours Maintenance", 'type' => 'Amenities', 'image' => '24h', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => '24 hours Maintenance'),
            array('title' => "Bank/ATM Facility", 'type' => 'Amenities', 'image' => 'atm', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Bank/ATM Facility'),
            array('title' => "Basketball Court", 'type' => 'Amenities', 'image' => 'basketball', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Basketball Court"'),
            array('title' => "Beach Access", 'type' => 'Amenities', 'image' => 'beach-access', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Beach Access"'),
            array('title' => "Bus services", 'type' => 'Amenities', 'image' => 'bus', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Bus services'),
            array('title' => "Business Center", 'type' => 'Amenities', 'image' => 'office', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Business Center'),
            array('title' => "Children's nursery", 'type' => 'Amenities', 'image' => 'babies', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => "Children's nursery"),
            array('title' => "Clubhouse", 'type' => 'Amenities', 'image' => 'dj', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Clubhouse'),
            array('title' => "Communal gardens", 'type' => 'Amenities', 'image' => 'communal-gardens', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Communal gardens'),
            array('title' => "Cycling tracks", 'type' => 'Amenities', 'image' => 'cycling', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Cycling tracks'),
            array('title' => "Fitness Center", 'type' => 'Amenities', 'image' => 'fitness', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Fitness Center'),
            array('title' => "Golf club and clubhouse", 'type' => 'Amenities', 'image' => 'golf-club', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Golf club and clubhouse'),
            array('title' => "Laundry Service", 'type' => 'Amenities', 'image' => 'laundry-services', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Laundry Service"'),
            array('title' => "Marina Berth", 'type' => 'Amenities', 'image' => 'marina', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Marina Berth'),
            array('title' => "Metro station", 'type' => 'Amenities', 'image' => 'metro', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Metro station"'),
            array('title' => "Mosque", 'type' => 'Amenities', 'image' => 'mosque', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Mosque'),
            array('title' => "Public park", 'type' => 'Amenities', 'image' => 'park', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Public park"'),
            array('title' => "Public parking", 'type' => 'Amenities', 'image' => 'park-public', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Public parking'),
            array('title' => "Public transport", 'type' => 'Amenities', 'image' => 'public-transport', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Public transport'),
            array('title' => "Recreational Facilities", 'type' => 'Amenities', 'image' => 'recreational', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Recreational Facilities'),
            array('title' => "Restaurants", 'type' => 'Amenities', 'image' => 'restaurants', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Restaurants'),
            array('title' => "School", 'type' => 'Amenities', 'image' => 'school', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'School'),
            array('title' => "Shopping mall", 'type' => 'Amenities', 'image' => 'mall', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Shopping mall'),
            array('title' => "Shops", 'type' => 'Amenities', 'image' => 'online', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Shops'),
            array('title' => "Sports academies", 'type' => 'Amenities', 'image' => 'sports', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Sports academies'),
            array('title' => "Squash courts", 'type' => 'Amenities', 'image' => 'squash', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Squash courts'),
            array('title' => "Tennis courts", 'type' => 'Amenities', 'image' => 'tennis', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => 'Tennis courts'),
            array('title' => "Valet Service", 'type' => 'Amenities', 'image' => 'valet', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => '', 'bayut_code' => "Valet Service"),
            array('title' => "Walking Trails", 'type' => 'Amenities', 'image' => 'walking', 'pf_type' => 'private', 'pf_code' => '', 'db_code' => 'WC', 'bayut_code' => 'Walking Trails'),
        );
        $portals = Portal::all();
        $metaArray = [];
        foreach ($features as $feature) {
            foreach ($portals as $portal) {
                $metaArray[] = [
                    'name' => $portal->name,
                    'value' => $feature['title']
                ];
            }
            $slug = Str::slug($feature['title']) . '-' . Str::uuid(); // Append a unique identifier to the slug
            DB::table('amenities')->updateOrInsert([
                'name' => $feature['title'],
            ], [
                'uuid' => Str::uuid(),
                'name' => $feature['title'],
                'slug' => $slug,
                'meta' => json_encode($metaArray),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $metaArray = [];
        }
    }
}
