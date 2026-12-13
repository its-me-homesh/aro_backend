<?php

namespace App\Http\Resources\Listing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Bed\BedMiniResource;
use App\Http\Resources\Bath\BathMiniResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Http\Resources\Developer\DeveloperMiniResource;
use App\Http\Resources\Project\ProjectViewResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Source\SourceMiniResource;
use App\Http\Resources\Category\CategoryMiniResource;
use App\Http\Resources\View\ViewMiniResource;
use App\Http\Resources\Amenity\AmenityMiniResource;
use App\Http\Resources\Entity\EntityMiniResource;

class ListingViewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        // return parent::toArray($request);
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'ref_number' => $this->ref_number,
            'title' => $this->title,
            'title_ar' => $this->title_ar,
            'description' => $this->description,
            'description_ar' => $this->description_ar,
            'purpose' => $this->purpose,
            'unit_number' => $this->unit_number,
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
            'bed_id' => $this->bed_id,
            'bed' => $this->whenLoaded('bed', function () {
                return new BedMiniResource($this->bed);
            }),
            'bath_id' => $this->bath_id,
            'bath' => $this->whenLoaded('bed', function () {
                return new BathMiniResource($this->bath);
            }),
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', function () {
                return new LocationMiniResource($this->location);
            }),
            'developer_id' => $this->developer_id,
            'developer' => $this->whenLoaded('developer', function () {
                return new DeveloperMiniResource($this->developer);
            }),
            'project_id' => $this->project_id,
            'project' => $this->whenLoaded('project', function () {
                return new ProjectViewResource($this->project);
            }),
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', function () {
                return new UserMiniResource($this->user);
            }),
            'marketed_by_id' => $this->marketed_by_id,
            'referred_by_id' => $this->referred_by_id,
            'source_id' => $this->source_id,
            'source' => $this->whenLoaded('source', function () {
                return new SourceMiniResource($this->source);
            }),
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', function () {
                return new CategoryMiniResource($this->category);
            }),

            'occupancy_id' => $this->occupancy_id,
            'entity_id' => $this->entity_id,
            'entity' => $this->whenLoaded('entity', function () {
                return new EntityMiniResource($this->parent);
            }),
            'meta' => $this->meta,
            'score_meta' => $this->score_meta,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'archived_at' => $this->archived_at,
            'published_at' => $this->published_at,
            'unpublished_at' => $this->unpublished_at,

            'featured_thumbnail_image' => $this->featured_thumbnail_image,
            'built_size_sqm' => $this->built_size_sqm,

            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updated_by_id,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'listing_score' => $this->listing_score,
            'plot_size_sqm' => $this->plot_size_sqm,
            'listing_relist_request' => $this->listing_relist_request,

            'views' => $this->whenLoaded('views', function () {
                return ViewMiniResource::collection($this->views);
            }),
            'amenities' => $this->whenLoaded('amenities', function () {
                return AmenityMiniResource::collection($this->amenities);
            }),
            'gallery' => $this->gallery,
            'floor_plans' => $this->floor_plans,
            'documents' => $this->documents
        ];
    }
}
