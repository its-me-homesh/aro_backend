<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Developer;

class DevelopersGetFromAXDeal extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:developers-get-from-ax-deal';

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
        $page = 1;
        $perPage = 200;
        $baseUrl = 'https://deals.axcrm.ae/backend/api/get-developers';
        $apiKey = 'Ahkjh465576@@572434';
        do {
            $url = "{$baseUrl}?key={$apiKey}&page={$page}&per_page={$perPage}";

          //  try {
                $response = Http::get($url);

                if ($response->successful()) {
                    $data = $response->json();

                    if (!empty($data['list']['data'])) {
                        foreach ($data['list']['data'] as $developer) {
                            $country_name = $developer['country'] != null ? $developer['country']['name'] : null;
                            $country = $country_name != null ? Country::where('name', $country_name)->first() : null;
                            $state_name = $developer['state'] != null ? $developer['state']['name'] : null;
                            $state = $state_name != null ? State::where('name', $state_name)->first() : null;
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
                                    'main_developer' => $developer['main_developer']?? null,
                                    'thumbnail_image_path' => $developer['thumbnail_image_path']?? null,
                                    'image_path' => $developer['image_path'] ?? null,
                                    'banner_image_path' => $developer['banner_image_path'] ?? null,
                                    'active' => $developer['active'],

                                    'state_id' => $state?->id ?? null,
                                    'country_id' => $country?->id ?? null,
                                    'trn_number' => $developer['trn_number'],
                                    'meta' => $developer
                                ]
                            );

                        }
                         $this->info("Page {$page} processed and .");
                        $page++;

                    } else {
                        $this->info("No more data to fetch.");

                    }
                } else {
                    $this->error("Failed to fetch API data: " . $response->status());
                    Log::info("Failed to fetch developers from AX DEAL API data: " . $response->status());
                }
//            } catch (\Exception $e) {
//                Log::info("Error fetching developers from AX DEAL API: " . $e->getMessage());
//                $this->error("Error: " . $e->getMessage());
//            }

            $hasNext = !empty($data['list']['next_page_url']);
        } while ($hasNext);

    }

}
