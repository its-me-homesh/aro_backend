<?php

namespace App\Http\Resources\Project;

use App\Http\Resources\Amenity\AmenityMiniResource;
use App\Http\Resources\Bed\BedResource;
use App\Http\Resources\Category\CategoryResource;
use App\Http\Resources\Developer\DeveloperMiniResource;
use App\Http\Resources\Entity\EntityResource;
use App\Http\Resources\Location\LocationResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Status\StatusMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return $this->resource->toArray();
        
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'developer_id' => $this->developer_id,
            'developer' => $this->whenLoaded('developer', function () {
                return new DeveloperMiniResource($this->developer);
            }),
            'name' => $this->name,
            'project_number' => $this->project_number,
            'unit_no_prefix' => $this->unit_no_prefix,
            'source' => $this->source,
            'permit_number' => $this->permit_number,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'permit_qr_image' => $this->permit_qr_image,
            'permit_validity' => $this->permit_validity,
            'full_name' => $this->full_name,
            'website_url' => $this->website_url,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'color_code' => $this->color_code,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'display_order' => $this->display_order,
            'meta' => $this->meta,
            'completion_date' => $this->completion_date,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', function () {
                return new LocationResource($this->location);
            }),

            'starting_price' => $this->starting_price,
            'status_id' => $this->status_id,
            'status' => $this->whenLoaded('status', function () {
                return new StatusMiniResource($this->status);
            }),
            'virtual_tour_url' => $this->virtual_tour_url,
            'youtube_video_url' => $this->youtube_video_url,
            'launch_date' => $this->launch_date,
            'post_handover' => $this->post_handover,
            'is_exclusive' => $this->is_exclusive ? true : false,
            'during_construction_terms' => $this->during_construction_terms,
            'active' => $this->active ? true : false,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ?? null,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updated_by_id ?? null,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'media' => $this->whenLoaded('media', function () {
                return $this->media;
            }),
            'documents' => $this->whenLoaded('documents', function () {
                return $this->documents;
            }),
            
            'categories' => $this->whenLoaded('categories', function () {
                return CategoryResource::collection($this->categories);
            }),
            'amenities' => $this->whenLoaded('amenities', function () {
                return AmenityMiniResource::collection($this->amenities);
            }),
            'paymentPlans' => $this->whenLoaded('paymentPlans', function () {
                return ProjectPaymentPlanResource::collection($this->paymentPlans);
            }),
        ];
        
    }
}
