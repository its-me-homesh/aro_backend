<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Location;
use App\Models\Type;

class ComplexMatchingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:complex-matching-command';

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
            $complexType = Type::where('model', 'App\\Models\\Location')->where('name', 'Complex/Development')->first();
            $complexes = Location::with('parent')->where('type_id', $complexType->id)->get(); //->where('name', 'Polo Residence E5')
        
            foreach ($complexes as $complex) {
                
                Log::info("Checking complex: {$complex->name}");
                $limit = 20;
                $page = 1;
                $totalPages = 1;
                $matched = false;
                $dataFound = false;
        
                do {
                    
                    $cleanComplexName = preg_replace('/\s*\([^)]*\)/', '', $complex->name); // removes anything in parentheses
                    $response = Http::withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                        'Accept' => 'application/json, text/plain, */*',
                        'Referer' => 'https://www.propertyfinder.ae/',
                    ])
                    ->withOptions([
                        'on_stats' => function (\GuzzleHttp\TransferStats $stats) {
                            $request = $stats->getRequest();
                        },
                    ])
                    ->get('https://www.propertyfinder.ae/api/pwa/locations', [
                        'locale' => 'en',
                        'filters.name' => $cleanComplexName,
                        'filters.location_type' => 'TOWER', // ✅ include this correctly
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
                            Log::info("Data found for {$complex->name} on page {$page}");
        
                            foreach ($data['data']['attributes'] as $attributes) {
                               
                                $pfName = $attributes['name'];
                                $pfPath = $attributes['path_name'];
                                $location_type = $attributes['location_type'];
                                
                                if ($location_type === 'TOWER') {
                                    
                                    $pfFullPathArray = explode(', ', $pfPath);
                                    $reversedPfFullPath = array_reverse($pfFullPathArray);
                                    $pfFullPath = $pfName . ", " . implode(', ', $reversedPfFullPath) . ", UAE";


                                    $normalizedPfName = strtolower(trim($pfName));
                                    
                                    $normalizedDbName = strtolower(trim($complex->name));
                                    $normalizedDbName = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbName); // Remove suffixes like "(JVC)" from the DB name
                                    
                                    $normalizedPfPath = strtolower(trim($pfFullPath));
                                    $normalizedDbPath = strtolower(trim($complex->full_path));
                                    $normalizedDbPath = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbPath);  // Remove suffixes from full path too if needed

                                    if ($normalizedPfName === $normalizedDbName && $normalizedPfPath === $normalizedDbPath) {
                                        Log::info("🎯 Exact match: PF($pfName) == DB($complex->name) PF_PATH($pfFullPath) DB_PATH($complex->full_path)");
                                        $matched = true;

                                        $complex->is_match = true;
                                        $complex->is_data_found = true;
                                        $complex->alias_name = $pfName;
                                        $complex->alias_full_path = $pfFullPath;
                                        $complex->save();

                                        break 2; // Exit both loops
                                    }
                                }
                            }
                        } else {
                            Log::warning("No attributes returned for {$complex->name} on page {$page}");

                            if ($complex->parent) {
                                
                                $parent = $complex->parent;
                                
                                $cleanParentName = preg_replace('/\s*\([^)]*\)/', '', $parent->name);

                                $cleanParentName = strtolower(trim(str_replace('the ', '', $parent->name)));
                                $cleanParentName = preg_replace('/\s*\([^)]*\)/', '', $cleanParentName);

                        
                                $parentResponse = Http::withHeaders([
                                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                                    'Accept' => 'application/json, text/plain, */*',
                                    'Referer' => 'https://www.propertyfinder.ae/',
                                ])
                                ->get('https://www.propertyfinder.ae/api/pwa/locations', [
                                    'locale' => 'en',
                                    'filters.name' => $cleanParentName,
                                    'filters.location_type' => 'SUBCOMMUNITY',
                                    'pagination.limit' => $limit,
                                    'pagination.page' => 1
                                ]);
                        
                                if ($parentResponse->successful()) {
                                    $parentData = $parentResponse->json();
                        
                                    if (!empty($parentData['data']['attributes'])) {
                                        foreach ($parentData['data']['attributes'] as $attr) {
                                            
                                            
                                            if ($attr['location_type'] === 'SUBCOMMUNITY' || $attr['location_type'] === 'COMMUNITY') {
                                                
                                                $pfName = $attr['name'];
                                                $pfPath = $attr['path_name'];
                        
                                                $pfFullPathArray = explode(', ', $pfPath);
                                                $reversedPfFullPath = array_reverse($pfFullPathArray);
                                                $pfFullPath = $pfName . ", " . implode(', ', $reversedPfFullPath) . ", UAE";
                        
                                                // remove the () and the from pf name, db name
                                                $normalizedPfName = strtolower(trim(preg_replace('/^the\s+/i', '', $pfName)));
                                                $normalizedPfName = preg_replace('/\s*\([^)]*\)/', '', $normalizedPfName);

                                    
                                                $normalizedDbName = strtolower(trim(preg_replace('/^the\s+/i', '', $parent->name)));
                                                $normalizedDbName = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbName);

                                                
                                                // remove the () and the from pf name, db name


                                                $normalizedPfPath = strtolower(trim(preg_replace('/^the\s+/i', '', $pfFullPath)));
                                                $normalizedPfPath = preg_replace('/\s*\([^)]*\)/', '', $normalizedPfPath);


                                                $normalizedDbPath = strtolower(trim(preg_replace('/^the\s+/i', '', $parent->full_path)));
                                                $normalizedDbPath = preg_replace('/\s*\([^)]*\)/', '', $normalizedDbPath);
                                                $this->info("normalizedPfName $normalizedPfName");
                                                $this->info("normalizedDbName $normalizedDbName");
                                                $this->info("normalizedPfPath $normalizedPfPath");
                                                $this->info("normalizedDbPath $normalizedDbPath");
                                                
                                                if ($normalizedPfName === $normalizedDbName && $normalizedPfPath === $normalizedDbPath) {
                                                    Log::info("🎯 Parent Match: PF($pfName) == DB({$parent->name})");
                        
                                                    $complex->alias_name = $pfName;
                                                    $complex->alias_full_path = $pfFullPath;
                                                    $parent->is_match = true;
                                                    $parent->is_data_found = true;
                                                    $parent->save();
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    Log::warning("Parent request failed for {$parent->name}: HTTP {$parentResponse->status()}");
                                }
                            }
                        }
                    } else {
                        Log::warning(" Request failed for {$complex->name}: HTTP {$response->status()}");
                        break;
                    }
        
                    $page++;
                } while ($page <= $totalPages);
        
                // Final decision
                if (! $matched) {
                    $complex->is_match = false;
                    Log::warning("❌ No match for {$complex->name} (data found: " . ($dataFound ? 'yes' : 'no') . ")");
                }
                $complex->is_data_found = $dataFound;
                $complex->is_process = true;
                $complex->save();
            }
        } catch (\Throwable $exception) {
            Log::error("🚨 Exception: " . $exception->getMessage());
        }
    }
}
