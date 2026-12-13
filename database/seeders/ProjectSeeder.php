<?php

namespace Database\Seeders;

use App\Models\Developer;
use App\Models\Project;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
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
                            $obj = Project::updateOrCreate(
                                ['name' => $project['name']],
                                [
                                    'name' => $project['name'],
                                    'developer_id' => $developer ? $developer->id : null,
                                    'permit_number' => $project['permit_number'] ?? null,
                                    'permit_issue_date' => $project['permit_issue_date'] ?? null,
                                    'permit_expiry_date' => $project['permit_expiry_date'] ?? null,
                                    'full_name' => $project['full_name'] ?? null,
                                    'website_url' => $project['website_url'] ?? null,
                                    'title' => $project['title'] ?? null,
                                    'description' => $project['description'] ?? null,
                                    'thumbnail_image_path' => $project['thumbnail_image_path'] ?? null,
                                    'image_path' => $project['image_path'] ?? null,
                                    'starting_price' => $project['starting_price'] ?? null,
                                    'banner_image_path' => $project['banner_image_path'] ?? null,
                                    'is_exclusive' => $project['is_exclusive'] ?? false,
                                    'meta' => $project,
                                    'created_by_id' => 1,
                                    'updated_by_id' => 1,
                                ]
                            );

                        }

                        $page++;

                    } else {
                       info("Project seeder No more data to fetch on page {$page}");
                    }
                } else {

                    Log::info("Failed to fetch developers from AX DEAL API data: " . $response->status());
                }
            } catch (\Exception $e) {
                Log::info("Error fetching developers from AX DEAL API: " . $e->getMessage());

            }

            $hasNext = !empty($data['list']['next_page_url']);
        } while ($hasNext);
    }
}
