<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Location;
use App\Models\Type;

class LocationMatchingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:location-matching-command';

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
        try {
            $communityType = Type::where('model', 'App\\Models\\Location')->where('name', 'Community')->first();
            $communities = Location::where('type_id', $communityType->id)->get();
        
            foreach ($communities as $community) {
                $this->info("Checking Community: {$community->name}");
                $limit = 20;
                $page = 1;
                $totalPages = 1;
                $matched = false;
                $dataFound = false;
        
                do {
                    
                    $cleanCommunityName = preg_replace('/\s*\([^)]*\)/', '', $community->name); // removes anything in parentheses
                    $response = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                        'Accept' => 'application/json, text/plain, */*',
                        'Referer' => 'https://www.propertyfinder.ae/',
                    ])
                    ->withOptions([
                        'on_stats' => function (\GuzzleHttp\TransferStats $stats) {
                            $request = $stats->getRequest();
                
                            // $this->info('cURL Request Info', [
                            //     'method'         => $request->getMethod(),
                            //     'uri'            => (string) $request->getUri(),
                            //     'headers'        => $request->getHeaders(),
                            //     'transfer_time'  => $stats->getTransferTime(),
                            //     'effective_uri'  => (string) $stats->getEffectiveUri(),
                            // ]);
                        },
                    ])
                    ->get('https://www.propertyfinder.ae/api/pwa/locations', [
                        'locale' => 'en',
                        'filters.name' => $cleanCommunityName,
                        'filters.location_type' => 'COMMUNITY', // ✅ include this correctly
                        'pagination.limit' => $limit,
                        'pagination.page' => $page
                    ]);

                    if ($response->successful()) {
                        $data = $response->json();
                        
                        if (isset($data['data']['meta']['total_pages'])) {
                            $totalPages = $data['data']['meta']['total_pages'];
                        }
        
                        if (!empty($data['data']['attributes']) && is_array($data['data']['attributes'])) {
                            $dataFound = true;
                            $this->info("Data found for {$community->name} on page {$page}");
        
                            foreach ($data['data']['attributes'] as $attributes) {
                                $pfName = $attributes['name'];
                                $pfPath = $attributes['path_name'];
                                $location_type = $attributes['location_type'];
                                
                                if ($location_type === 'COMMUNITY') {
                                    
                                    $pfFullPathArray = explode(', ', $pfPath);
                                    $reversedPfFullPath = array_reverse($pfFullPathArray);
                                    $pfFullPath = $pfName . ", " . implode(', ', $reversedPfFullPath) . ", UAE";


                                    $normalizedPfName = strtolower(trim($pfName));
                                    $normalizedPfName = preg_replace('/\s*\([^)]*\)/', '', $normalizedPfName); // Remove suffixes like "(JVC)" from the DB name

                                    $normalizedDbName = strtolower(trim($community->name));
                                    $normalizedDbName = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbName); // Remove suffixes like "(JVC)" from the DB name
                                    
                                    $normalizedPfPath = strtolower(trim($pfFullPath));
                                    $normalizedPfPath = preg_replace('/\s*\([^)]*\)/', '', $normalizedPfPath);  // Remove suffixes from full path too if needed
                                    
                                    $normalizedDbPath = strtolower(trim($community->full_path));
                                    $normalizedDbPath = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbPath);  // Remove suffixes from full path too if needed

                                    if ($normalizedPfName === $normalizedDbName && $normalizedPfPath === $normalizedDbPath) {
                                        $this->info("🎯 Exact match: PF($pfName) == DB($community->name) PF_PATH($pfFullPath) DB_PATH($community->full_path)");
                                        $matched = true;

                                        $community->is_match = true;
                                        $community->is_data_found = true;
                                        $community->alias_name = $pfName;
                                        $community->alias_full_path = $pfFullPath;
                                        $community->save();

                                        break 2; // Exit both loops
                                    }
                                }
                            }
                        } else {
                            $this->info("❌ No attributes returned for {$community->name} on page {$page}");
                        }
        
                    } else {
                        $this->info("❌ Request failed for {$community->name}: HTTP {$response->status()}");
                        break;
                    }
        
                    $page++;
                } while ($page <= $totalPages);
        
                // Final decision
                if (! $matched) {
                    $community->is_match = false;
                    $this->info("❌ No match for {$community->name} (data found: " . ($dataFound ? 'yes' : 'no') . ")");
                }
                $community->is_data_found = $dataFound;
                $community->is_process = true;
                $community->save();
            }
        } catch (\Throwable $exception) {
            $this->info("🚨 Exception: " . $exception->getMessage());
        }        
    }
}
