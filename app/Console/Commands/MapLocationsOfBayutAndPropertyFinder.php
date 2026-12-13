<?php

namespace App\Console\Commands;

use App\Models\Location;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PDO;

class MapLocationsOfBayutAndPropertyFinder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:map-locations-of-bayut-and-property-finder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $pages = 20;

        $location_names = [];
        $locations_full_paths = [];
        $data = [];
        $locations_bayut = Location::pluck('name')->toArray(); // Bayut names
        $locations_bayut_full_paths = Location::pluck('full_path')->toArray(); // Bayut full paths
    
        // Collect PF location data
        for ($i = 1; $i <= $pages; $i++) {
            $data = array_merge($data, $this->getLocation($i));
        }
    
        foreach ($data as $location) {
            $location_names[] = $location['name'];
            $locations_full_paths[] = $location['path_name'];
        }
    
        // Determine max row count (so all columns align)
        $max = max(count($location_names), count($locations_bayut));
    
        // Create the CSV file
        $csv_file = fopen('locations.csv', 'w');
        fputcsv($csv_file, ['PF Name', 'PF Full Path', 'Bayut Name','Bayut Full Path']); // Headers
    
        for ($i = 0; $i < $max; $i++) {
            $pf_name = $location_names[$i] ?? '';
            $pf_path = $locations_full_paths[$i] ?? '';
            $bayut_name = $locations_bayut[$i] ?? '';
            $bayut_full_path = $locations_bayut_full_paths[$i] ?? '';
    
            fputcsv($csv_file, [$pf_name, $pf_path, $bayut_name, $bayut_full_path]);
        }
    
        fclose($csv_file);
    
        $this->info('✅ locations.csv generated successfully.');
    }

    function getLocation($page)
    {
        $res = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0',
            'Accept' => 'application/json',
        ])->get('https://www.propertyfinder.ae/api/pwa/locations?locale=en&filters.name=dubai&pagination.limit=500&pagination.page=' . $page);

        $data = $res->json();

        if (isset($data['data'])) {
            return isset($data['data']['attributes']) ? $data['data']['attributes'] : [];
        } else {
            return [];
        }
    }
}



// $total_starts_with = [];
        // $total_still_unmatched = [];

        // // Now find similar (prefix-matched) entries in your DB for each not matched
        // foreach ($locations_not_matched as $unmatched) {
        //     $prefix_matches = array_filter($locations_bayut, function ($existing_location) use ($unmatched) {
        //         return str_starts_with($existing_location, $unmatched);
        //     });

        //     if (!empty($prefix_matches)) {
        //         foreach ($prefix_matches as $match) {
        //             $total_starts_with[$unmatched] = $match;
        //         }
        //     } else {
        //         $total_still_unmatched[] = $unmatched;
        //     }
        // }

        // $this->info("Total locations still unmatched: " . count($total_still_unmatched));
        // $this->info("Total locations starts with: " . count($total_starts_with));

        // $total_starts_with = [];
        // $total_still_unmatched = [];

        // // Now find similar (prefix-matched) entries in your DB for each not matched
        // foreach ($locations_not_matched as $unmatched) {
        //     $prefix_matches = array_filter($locations_bayut, function ($existing_location) use ($unmatched) {
        //         return str_ends_with($existing_location, $unmatched);
        //     });

        //     if (!empty($prefix_matches)) {
        //         foreach ($prefix_matches as $match) {
        //             $total_starts_with[$unmatched] = $match;
        //         }
        //     } else {
        //         $total_still_unmatched[] = $unmatched;
        //     }
        // }

        // $this->info("Total locations still unmatched: " . count($total_still_unmatched));
        // $this->info("Total locations ends with: " . count($total_starts_with));