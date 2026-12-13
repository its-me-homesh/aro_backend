<?php

namespace App\Jobs;

use App\Models\Amenity;
use App\Models\Bath;
use App\Models\Bed;
use App\Models\Category;
use App\Models\ImportLog;
use App\Models\ImportLogItem;
use App\Models\Listing;
use App\Models\Media;
use App\Models\Type;
use App\Models\User;
use App\Traits\FilesTrait;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessBayutListingXML implements ShouldQueue
{
    use Queueable, Batchable;
    use FilesTrait;

    /**
     * Create a new job instance.
     */
    public function __construct(public array $item, public int $entityId, public int $importLogId)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $item = $this->item;
        $importLog = ImportLog::find($this->importLogId);
        $listing = Listing::where('old_crm_ref_number', $item['Property_Ref_No'])->where('entity_id', $this->entityId)->first();
        if ($listing && $listing->crm_last_updated_at >= $item['Last_Updated']) {
            $importLog->increment('skipped');
            return;
        }
        DB::beginTransaction();
        try {
            $bedId = Bed::where('name', $item['bedroom'] ?? null)->first()->id ?? null;
            $bathroomId = Bath::where('name', $item['bathroom'] ?? null)->first()->id ?? null;

            $location_array = [
                'city' => $item['City'] ?? null,
                'community' => $item['Locality'] ?? null,
                'sub_community' => $item['Sub_Locality'] ?? null,
                'property_name' => $item['Tower_Name'] ?? null,
            ];
            $locations = createOrGetLocationFromBayutListingXML($location_array);
            $locationId = ($locations['building_tower_id'] != null ? $locations['building_tower_id'] : ($locations['sub_community_id'] != null ? $locations['sub_community_id'] : ($locations['community_id'] != null ? $locations['community_id'] : $locations['city_id'])));

            $user = User::where('email', $item['Listing_Agent_Email'] ?? null)->first();
            if (!$user && !empty($item['Listing_Agent_Email'])) {
                $agentName = $item['Listing_Agent'] ?? null;
                if (!empty($agentName)) {
                    $user = User::create([
                        'first_name' => explode(' ', $agentName)[0] ?? null,
                        'last_name' => explode(' ', $agentName)[1] ?? null,
                        'name' => $agentName,
                        'email' => $item['Listing_Agent_Email'],
                        'mobile' => $item['Listing_Agent_Phone'] ?? null,
                    ]);
                    //Assign role and entity here
                    $user->assignRole('Agent');
                    $user->entities()->sync([
                        $this->entityId
                    ]);
                    $user->save();
                    
                }
            }else{
                //Check if role and entity already assigned if not assign role and entity

                if (!$user->hasRole('Agent')) {
                    $user->assignRole('Agent');
                }
                if (!$user->entities->contains($this->entityId)) {
                    $user->entities()->syncWithoutDetaching([
                        $this->entityId
                    ]);
                }
                $user->save();
            }

            $category = Category::where('name', $item['Property_Type'])->first();
            if (!$category && !empty($item['Property_Type'])) {
                $category = Category::create([
                    'name' => $item['Property_Type'],
                    'model' => Listing::class
                ]);
            }

            $amenities = [];
            foreach ($item['Features']['Feature'] ?? [] as $feature) {
                $amenity = Amenity::where('name', $feature)->first();
                if (!$amenity) {
                    $amenity = Amenity::create([
                        'name' => $feature,
                    ]);
                }
                $amenities[] = $amenity->id;
            }

            $photos = [];
            if (!empty($item['Images'])) {
                $typeId = Type::where('name', 'Image')->where('model', Media::class)->first()->id ?? null;
                foreach ($item['Images']['Image'] ?? [] as $photo) {
                    $fileName = basename($photo);
                    $media = Media::where('name', $fileName)->where('type_id', $typeId)->first();
                    if (empty($media)) {
                        $image = $this->copyImageFromUrl($photo,'ax-capital/aro_crm/aro-test/upload/');
                        $media = Media::create([
                            'name' => $fileName,
                            'full_path' => $image['original'] ?? null,
                            'original_path' => $image['original'] ?? null,
                            'thumbnail_path' => $image['thumbnail'] ?? null,
                            'type_id' => $typeId,
                        ]);
                    }
                    if(!empty($media->id)){
                        $photos[] = $media->id;
                    }
                }
            }

            $listing = Listing::where('old_crm_ref_number', $item['Property_Ref_No'])->where('entity_id', $this->entityId)->first();

            $data = [
                'entity_id' => $this->entityId,
                'old_crm_ref_number' => $item['Property_Ref_No'],
                'title' => !empty($item['Property_Title']) ? $item['Property_Title'] : null,
                'description' => !empty($item['Property_Description']) ? $item['Property_Description'] : null,
                'purpose' => ($item['Property_purpose'] ?? null) == 'Rent' ? 'Rent' : 'Sale',
                'plot_size' => !empty($item['plotArea']) ? $item['plotArea'] : null,
                'built_size' => !empty($item['Property_Size']) ? $item['Property_Size'] : null,
                'size_unit' => !empty($item['Property_Size_Unit']) ? ucwords(strtolower($item['Property_Size_Unit'])) : null,
                'price' => !empty($item['Price']) ? $item['Price'] : null,
                'price_frequency' => !empty($item['Rent_Frequency']) ? ucwords(strtolower($item['Rent_Frequency'])) : null,
                'completion_status' => "Off-Plan Primary",
                'furnished' => ($item['Furnished'] ?? null) == 'Yes' ? 'Furnished' : ($item['Furnished'] == 'Partly' ? 'Semi-Furnished' : 'Unfurnished'),
                'status' => 'Published',
                'video_url' => !empty($item['Videos']['Video']) ? $item['Videos']['Video'] : null,
                'permit_number' => !empty($item['Permit_Number']) ? $item['Permit_Number'] : null,
                'bed_id' => $bedId,
                'bath_id' => $bathroomId,
                'location_id' => $locationId,
                'user_id' => $user->id ?? null,
                'category_id' => $category->id ?? null,
                'crm_last_updated_at' => $item['Last_Updated'],
            ];

            if ($listing) {
                $listing->update($data);
                $importLog->increment('updated');
            } else {
                $listing = Listing::create($data);
                $importLog->increment('created');
            }

            $listing->amenities()->sync($amenities);
            $listing->media()->sync($photos);
            $importLog->increment('processed');
            ImportLogItem::create([
                'import_log_id' => $importLog->id,
                'data' => $item,
                'type' => 'processed'
            ]);
            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();
            $importLog->increment('failed');
            ImportLogItem::create([
                'import_log_id' => $importLog->id,
                'data' => $item,
                'type' => 'failed'
            ]);
            Log::error('Failed to import listing from bayut for entity: ' . $this->entityId. ', error: ' . $exception->getMessage());
        }
    }
}
