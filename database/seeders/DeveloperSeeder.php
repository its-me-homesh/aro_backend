<?php

namespace Database\Seeders;

use App\Imports\DevelopersImport;
use App\Models\Country;
use App\Models\Developer;
use App\Models\State;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Artisan;
class DeveloperSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
     //   Artisan::call('app:developers-get-from-ax-deal');
//        try {
//            $cities = public_path('sql/developers.csv');
//            Excel::import(new DevelopersImport, $cities);
//        } catch (\Exception $e) {
//            Log::error('An error occurred while syncing Data: ' . $e->getMessage()." Line ". $e->getLine(). " File ". $e->getFile());
//        }

        $page = 1;
        $perPage = 200;
        $baseUrl = 'https://deals.axcrm.ae/backend/api/get-developers';
        $apiKey = 'Ahkjh465576@@572434';
        do {
            $url = "{$baseUrl}?key={$apiKey}&page={$page}&per_page={$perPage}";

            try {
                $response = Http::get($url);

                if ($response->successful()) {
                    $data = $response->json();

                    if (!empty($data['list']['data'])) {
                        foreach ($data['list']['data'] as $developer) {
                            $country_name = $developer['country'] != null ? $developer['country']['name'] : null;
                            $country = $country_name != null ? Country::where('name', $country_name)->first() : null;
                            $state_name = $developer['state'] != null ? $developer['state']['name'] : null;
                            $state = $state_name != null ? State::where('name', $state_name)->first() : null;
//                        $city_name = $developer['city'] !=null ?  $developer['city']['name'] : null;
//                        $city = $city_name !=null ? City::where('name',$city_name)->first() : null;
                            $obj = Developer::updateOrCreate(
                                ['name' => $developer['name']],
                                [
                                    'name' => $developer['name'],
                                    'full_name' => $developer['full_name'],
                                    'contact_no' => $developer['contact_no'],
                                    'contact_email' => $developer['contact_email'],
                                    'description' => $developer['description'],
                                    'website_url' => $developer['website_url'],
                                    'address' => $developer['address'] ?? null,
                                    'address_line_1' => $developer['address_line_1'] ?? null,
                                    'address_line_2' => $developer['address_line_2'] ?? null,
                                    'main_developer' => $developer['main_developer'],
                                    'thumbnail_image_path' => $developer['thumbnail_image_path'],
                                    'image_path' => $developer['image_path'],
                                    'banner_image_path' => $developer['banner_image_path'],
                                    'active' => $developer['active'],
                                    // 'city_id' => $city?->id ?? null,
                                    'state_id' => $state?->id ?? null,
                                    'country_id' => $country?->id ?? null,
                                    'trn_number' => $developer['trn_number'],
                                    'meta' => $developer,
                                    'created_by_id' => 1,
                                    'updated_by_id' => 1,
                                ]
                            );

                        }
                        info("Page {$page} processed and .");
                        $page++;

                    } else {
                        info("No more data to fetch.");

                    }
                } else {

                    Log::info("Failed to fetch developers from AX DEAL API data: " . $response->status());
                }
            } catch (\Exception $e) {
                Log::info("Error fetching developers from AX DEAL API: " . $e->getMessage());
//                $this->error("Error: " . $e->getMessage());
            }

            $hasNext = !empty($data['list']['next_page_url']);
        } while ($hasNext);
    }
}
