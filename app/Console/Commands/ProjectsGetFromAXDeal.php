<?php

namespace App\Console\Commands;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Country;
use App\Models\Developer;
use App\Models\Location;
use App\Models\Portal;
use App\Models\Project;
use App\Models\ProjectAmenity;
use App\Models\ProjectCategory;
use App\Models\State;
use App\Models\Status;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psy\Util\Str;

class ProjectsGetFromAXDeal extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:projects-get-from-ax-deal';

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
        $baseUrl = 'https://deals.axcrm.ae/backend/api/get-projects';
        $apiKey = 'Ahkjh465576@@572434';
        do {
            $url = "{$baseUrl}?key={$apiKey}&page={$page}&per_page={$perPage}";

            try {
                $response = Http::get($url);

                if ($response->successful()) {
                    $data = $response->json();

                    if (!empty($data['list']['data'])) {
                        foreach ($data['list']['data'] as $project) {
                            $developer_name = $project['developer'] != null ? $project['developer']['name'] : null;
                            $developer = $developer_name != null ? Developer::where('name', $developer_name)->first() : null;
                            if ($developer) {
                                $obj = Project::updateOrCreate(
                                    ['name' => $project['name']],
                                    [
                                        'name' => $project['name'],
                                        'developer_id' => $developer ? $developer->id : null,
                                        'permit_number' => $project['permit'] ?? null,
                                        'permit_issue_date' => $project['permit_issue_date'] ?? null,
                                        'permit_expiry_date' => $project['permit_expiry_date'] ?? null,
                                        'full_name' => $project['full_name'] ?? null,
                                        'website_url' => $project['website_url'] ?? null,
                                        'title' => $project['title'] ?? null,
                                        'description' => $project['description'] ?? null,
                                        'image_path' => $project['image_path'] ?? null,
                                        'banner_image_path' => $project['banner_image_path'] ?? null,
                                        'starting_price' => $project['starting_price'] ?? null,
                                        'completion_date' => $project['completion_date'] ?? null,
                                        'launch_date' => $project['launch_date'] ?? null,
                                        'status_id' => Status::where('name', $project['status'])->where('model', 'App\Models\Project')->first()?->id ?? null,
                                        'meta' => $project,
                                    ]
                                );

                                $categories = $project['categories'] ?? [];

                                if (is_array($categories) && count($categories) > 0) {
                                    foreach ($categories as $category) {
                                        $categoryObj = Category::where('name', $category)->first();
                                        if ($categoryObj) {
                                            $categoriesIds[] = $categoryObj->id;
                                            ProjectCategory::updateOrCreate(
                                                [
                                                    'project_id' => $obj->id,
                                                    'category_id' => $categoryObj->id,
                                                ],
                                                [
                                                    'project_id' => $obj->id,
                                                    'category_id' => $categoryObj->id,
                                                ]
                                            );
                                        } else {
                                            $categoryObj = new Category();
                                            $categoryObj->name = $category['name'];
                                            $categoryObj->slug = $category['slug'];
                                            $categoryObj->model = Project::class;
                                            $categoryObj->description = $category['description'];
                                            $categoryObj->icon = $category['icon'];
                                            $categoryObj->badge = $category['badge'];
                                            $categoryObj->meta = $category;
                                            $categoryObj->save();
                                            $categoriesIds[] = $categoryObj->id;
                                            ProjectCategory::updateOrCreate(
                                                [
                                                    'project_id' => $obj->id,
                                                    'category_id' => $categoryObj->id,
                                                ],
                                                [
                                                    'project_id' => $obj->id,
                                                    'category_id' => $categoryObj->id,
                                                ]
                                            );
                                        }
                                    }
                                }
                                $amenities = $project['amenities'] ?? [];
                                if (is_array($amenities) && count($amenities) > 0) {
                                    foreach ($amenities as $amenity) {
                                        $amenityObj = Amenity::where('name', $amenity)->first();
                                        if ($amenityObj) {
                                            ProjectAmenity::updateOrCreate(
                                                [
                                                    'project_id' => $obj->id,
                                                    'amenity_id' => $amenityObj->id,
                                                ],
                                                [
                                                    'project_id' => $obj->id,
                                                    'amenity_id' => $amenityObj->id,
                                                ]
                                            );
                                        } else {
                                            $amenityObj = new Amenity();
                                            $amenityObj->name = $amenity['name'];
                                            $amenityObj->slug = $amenity['slug'] ?? Str::slug($amenity['name']);
                                            $amenityObj->save();

                                            ProjectAmenity::updateOrCreate(
                                                [
                                                    'project_id' => $obj->id,
                                                    'amenity_id' => $amenityObj->id,
                                                ],
                                                [
                                                    'project_id' => $obj->id,
                                                    'amenity_id' => $amenityObj->id,
                                                ]
                                            );
                                        }
                                    }
                                }
                                $location = $project['meta']['location'] ?? [];
                                $area = $location['area']['englishName'] ?? null;
                                $street = $location['street']['englishName'] ?? null;
                                $city = $location['state']['englishName'] ?? null;
                                $country = $location['country']['englishName'] ?? null;
                                $longitude = $location['googleCoordinates']['longitude'] ?? null;
                                $latitude = $location['googleCoordinates']['latitude'] ?? null;
                                //  $country = $country == 'United Arab Emirates' ? 'UAE' : $country;
                                if ($street != '') {
                                    $street = str_replace($area, '', $street);
                                    $street = str_replace(',', '', $street);
                                    $street = trim($street);
                                    $slug = '/' . strtolower(str_replace(' ', '-', $city)) . '/' . strtolower(str_replace(' ', '-', $area)) . '/' . strtolower(str_replace(' ', '-', $street));
                                    $location = Location::where('name', trim($street))->orWhere('slug', $slug)->first();
                                    // if (!$location) {
                                    //     $location = new Location();
                                    //     $location->name = $street;
                                    //     $location->slug = $slug;
                                    //     $location->type_id = 23;
                                    //     $location->level = 4;
                                    //     $location->longitude = $longitude;
                                    //     $location->latitude = $latitude;

                                       
                                    // }
                                    $obj->location_id = $location->id ?? null;
                                    $obj->save();
                                   
                                }
                            }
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
            } catch (\Exception $e) {
                Log::info("Error fetching developers from AX DEAL API: " . $e->getMessage());
                $this->error("Error: " . $e->getMessage());
            }

            $hasNext = !empty($data['list']['next_page_url']);
        } while ($hasNext);
    }
}
