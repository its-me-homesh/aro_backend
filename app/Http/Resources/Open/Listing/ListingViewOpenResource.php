<?php

namespace App\Http\Resources\Open\Listing;;

use App\Http\Resources\Open\Amenity\AmenityOpenResource;
use App\Http\Resources\Open\Category\CategoryOpenResource;
use App\Http\Resources\Open\Developer\DeveloperOpenResource;
use App\Http\Resources\Open\Location\LocationOpenResource;
use App\Http\Resources\Open\Portal\PortalOpenResource;
use App\Http\Resources\Open\Project\ProjectOpenResource;
use App\Http\Resources\Open\User\UserOpenResource;
use App\Http\Resources\Open\View\ViewOpenResource;
use App\Http\Resources\Portal\PortalMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingViewOpenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'ref_number' => $this->ref_number,
            'title' => $this->title,
            'title_ar' => $this->title_ar,
            'description' => $this->description,
            'description_ar' => $this->description_ar,
            'purpose' => $this->purpose,
            'title_deed_number' => $this->title_deed_number,
            'plot_size' => $this->plot_size,
            'built_size' => $this->built_size,
            'size_unit' => $this->size_unit,
            'price' => $this->price,
            'price_frequency' => $this->price_frequency,
            'hide_price' => $this->hide_price,
            'changes_pending' => $this->changes_pending,
            'service_charges' => $this->service_charges,
            'payment_method' => $this->payment_method,
            'down_payment_price' => $this->down_payment_price,
            'cheques' => $this->cheques,
            'completion_status' => $this->completion_status,
            'built_year' => $this->built_year,
            'floor_number' => $this->floor_number,
            'building_stories' => $this->building_stories,
            'parkings' => $this->parkings,
            'furnished' => $this->furnished,
            'status' => $this->status,
            'state' => $this->state,
            'view_360_url' => $this->view_360_url,
            'villa_type' => $this->villa_type,
            'video_url' => $this->video_url,
            'short_link' => $this->short_link,
            'availability_date' => $this->availability_date,
            'permit_number' => $this->permit_number,
            'permit_qr_image' => $this->permit_qr_image,
            'permit_validity' => $this->permit_validity,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'is_featured' => $this->is_featured,
            'is_exclusive' => $this->is_exclusive,
            'exclusive_start_date' => $this->exclusive_start_date,
            'exclusive_end_date' => $this->exclusive_end_date,
            'contract_start_date' => $this->contract_start_date,
            'contract_end_date' => $this->contract_end_date,
            'meta' => $this->meta,
            'score_meta' => $this->score_meta,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'archived_at' => $this->archived_at,
            'published_at' => $this->published_at,
            'unpublished_at' => $this->unpublished_at,
            'deleted_at' => $this->deleted_at,
            'featured_thumbnail_image' => $this->featured_thumbnail_image,
            'built_size_sqm' => $this->built_size_sqm,
            'beds' => $this->whenLoaded('bed', function () {
                return $this->bed->name ?? null;
            }),
            'baths' => $this->whenLoaded('bath', function () {
                return $this->bath->name ?? null;
            }),
            'views' => $this->whenLoaded('views', function () {
                return ViewOpenResource::collection($this->views);
            }),
            'amenities' => $this->whenLoaded('amenities', function () {
                return AmenityOpenResource::collection($this->amenities);
            }),
            'portals' => $this->whenLoaded('portals', function () {
                return PortalOpenResource::collection($this->portals);
            }),
            'category' => $this->whenLoaded('category', function () {
                return new CategoryOpenResource($this->category);
            }),
            'location' => $this->whenLoaded('location', function () {
                return new LocationOpenResource($this->location);
            }),
            'developer' => $this->whenLoaded('developer', function () {
                return new DeveloperOpenResource($this->developer);
            }),
            'project' => $this->whenLoaded('project', function () {
                return new ProjectOpenResource($this->project);
            }),
            'user' => $this->whenLoaded('user', function () {
                return new UserOpenResource($this->user);
            }),
            'gallery' => $this->whenLoaded('gallery', function () {
                return $this->gallery->pluck('original_path') ?? [];
            }),
            'floorPlans' => $this->whenLoaded('floorPlans', function () {
                return $this->floorPlans->pluck('original_path') ?? [];
            }),
        ];
    }
}
