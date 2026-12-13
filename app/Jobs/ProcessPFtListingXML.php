<?php

namespace App\Jobs;

use App\Models\Amenity;
use App\Models\Bath;
use App\Models\Bed;
use App\Models\Category;
use App\Models\Developer;
use App\Models\ImportLog;
use App\Models\ImportLogItem;
use App\Models\Listing;
use App\Models\Media;
use App\Models\Type;
use App\Models\User;
use App\Models\View;
use App\Traits\FilesTrait;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessPFtListingXML implements ShouldQueue
{
    use Queueable, Batchable;
    use FilesTrait;

    /**
     * Create a new job instance.
     */
    public function __construct(public array $item, public int $entityId, public int $importLogId, public string $crmLastUpdatedAt)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $item = $this->item;
        $importLog = ImportLog::find($this->importLogId);
        $listing = Listing::where('old_crm_ref_number', $item['reference_number'])->where('entity_id', $this->entityId)->first();
        if ($listing && $listing->crm_last_updated_at >= $this->crmLastUpdatedAt) {
            $importLog->increment('skipped');
            return;
        }
        DB::beginTransaction();
        try {
            $item['bedroom'] = $item['bedroom'] == '0' ? 'Studio' : $item['bedroom'];
            if($item['property_type'] == 'OF'){ //if office then it also come as 0 which is not = studio
                $item['bedroom'] =  $item['bedroom'] == '0' ? null : $item['bedroom'];
            }
            $bedId = Bed::where('name', $item['bedroom'] ?? null)->first()->id ?? null;
            $bathroomId = Bath::where('name', $item['bathroom'] ?? null)->first()->id ?? null;
            $location_array = [
                'city' => $item['city'] ?? null,
                'community' => $item['community'] ?? null,
                'sub_community' => $item['sub_community'] ?? null,
                'property_name' => $item['property_name'] ?? null,
            ];
            // $locations = createOrGetLocationFromPFListingXML($location_array);
            // $locationId = $locations['sub_community_id'] ?? null;
            $locationId = null;
            $developer = Developer::where('name', $item['developer'] ?? null)->first();
            if (!$developer && !empty($item['developer'])) {
                $developer = Developer::create([
                    'name' => $item['developer'],
                ]);
            }
            $user = User::where('email', $item['agent']['email'] ?? null)->first();
            if (!$user && !empty($item['agent']['email'])) {
                $agentName = $item['agent']['name'] ?? null;
                if (!empty($agentName)){
                    $user = User::create([
                        'first_name' => explode(' ', $agentName)[0] ?? null,
                        'last_name' => explode(' ', $agentName)[1] ?? null,
                        'name' => $agentName,
                        'email' => $item['agent']['email'],
                        'mobile' => !empty($item['agent']['phone']) ? $item['agent']['phone'] : null,
                        'thumbnail_image_path' => !empty($item['agent']['photo']) ? $item['agent']['photo'] : null,
                        'license_no' => !empty($item['agent']['license_no']) ? $item['agent']['license_no'] : null,
                        'bio' => !empty($item['agent']['info']) ? $item['agent']['info'] : null,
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

            $categoryName = Listing::PF_PROPERTY_TYPE[$item['property_type']] ?? ($item['property_type'] ?? null);
            $category = Category::where('name', $categoryName)->first();
            if (!$category && !empty($item->property_type)) {
                $category = Category::create([
                    'name' => $categoryName,
                    'model' => Listing::class
                ]);
            }

            $amenities = [];
            if (!empty($item['commercial_amenities'])){
                foreach (explode(',', $item['commercial_amenities']) as $type) {
                    $amenityName = Listing::PF_AMENITY[$type] ?? $type;
                    $amenity = Amenity::where('name', $amenityName)->first();

                    $typeId = Type::where('name', 'Commercial')->where('model', Amenity::class)->first()->id ?? null;
                    if (!$amenity) {
                        $amenity = Amenity::create([
                            'name' => $amenityName,
                            'type_id' => $typeId,
                        ]);
                    }
                    $amenities[] = $amenity->id;
                }
            }

            if (!empty($item['private_amenities'])){
                foreach (explode(',', $item['private_amenities']) as $type) {
                    $amenityName = Listing::PF_AMENITY[$type] ?? $type;
                    $amenity = Amenity::where('name', $amenityName)->first();

                    $typeId = Type::where('name', 'Private')->where('model', Amenity::class)->first()->id ?? null;
                    if (!$amenity) {
                        $amenity = Amenity::create([
                            'name' => $amenityName,
                            'type_id' => $typeId,
                        ]);
                    }
                    $amenities[] = $amenity->id;
                }
            }

            if (!empty($item['amenities'])){
                foreach (explode(',', $item['amenities']) as $type) {
                    $amenityName = Listing::PF_AMENITY[$type] ?? $type;
                    $amenity = Amenity::where('name', $amenityName)->first();

                    if (!$amenity) {
                        $amenity = Amenity::create([
                            'name' => $amenityName
                        ]);
                    }
                    $amenities[] = $amenity->id;
                }
            }

            $views = [];

            if (!empty($item['view'])){
                $viewNames = json_decode($item['view'], true);
                foreach ($viewNames ?? [] as $viewName) {
                    $view = View::where('name', $viewName)->first();
                    if (!$view) {
                        $view = View::create([
                            'name' => $viewName,
                        ]);
                    }
                    $views[] = $view->id;
                }
            }

            $photos = [];
            if (!empty($item['photo'])){
                $typeId = Type::where('name', 'Image')->where('model', Media::class)->first()->id ?? null;
                foreach ($item['photo']['url'] ?? [] as $photo) {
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

            $data = [
                'entity_id' => $this->entityId,
                'old_crm_ref_number' => $item['reference_number'],
                'title' => !empty($item['title_en'] ) ? $item['title_en'] : null,
                'description' => !empty($item['description_en']) ? $item['description_en'] : null,
                'plot_size' => !empty($item['plot_size']) ? $item['plot_size'] : null,
                'built_size' => !empty($item['size']) ? $item['size'] : null,
                'price' => $item['price']['yearly'] ?? ($item['price'] ?? null),
                'payment_method' => (Listing::PAYMENT_METHOD[explode(',', $item['payment_method'] ?? "")[0]] ?? null),
                'down_payment_price' => !empty($item['down_payment_price']) ? $item['down_payment_price'] : null,
                'cheques' => !empty($item['cheques']) ? $item['cheques'] : null,
                'completion_status' => "Off-Plan Primary",
                'built_year' => !empty($item['build_year'])? $item['build_year'] : null,
                'floor_number' => !empty($item['floor']) ? $item['floor'] : null,
                'parkings' => !empty($item['parking']) ? $item['parking'] : null,
                'furnished' => ($item['furnished'] ?? null) == 'Yes' ? 'Furnished' : 'Unfurnished',
                'status' => 'Published',
                'view_360_url' => !empty($item['view360']) ? $item['view360'] : null,
                'video_url' => !empty($item['video_tour_url']) ? $item['video_tour_url'] : null,
                'availability_date' => !empty($item['availability_date']) ? $item['availability_date'] : null,
                'permit_number' => !empty($item['permit_number']) ? $item['permit_number'] : null,
                'bed_id' => $bedId,
                'bath_id' => $bathroomId,
                'location_id' => $locationId,
                'developer_id' => $developer->id ?? null,
                'user_id' => $user->id ?? null,
                'category_id' => $category->id ?? null,
                'crm_last_updated_at' => $this->crmLastUpdatedAt,
            ];

            if ($listing) {
                $listing->update($data);
                $importLog->increment('updated');
            } else {
                $listing = Listing::create($data);
                $importLog->increment('created');
            }

            $listing->amenities()->sync($amenities);
            $listing->views()->sync($views);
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
            Log::error('Failed to import listing from property finder for entity: ' . $this->entityId. ', error: ' . $exception->getMessage());
        }
    }
}
