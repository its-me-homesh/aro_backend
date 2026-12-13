<?php

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Developer\DeveloperMiniResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Amenity\AmenityMiniResource;
use App\Http\Resources\Category\CategoryResource;
use App\Http\Resources\Project\ProjectCategoryResource;
use App\Http\Resources\Project\ProjectPaymentPlanResource;
class ProjectViewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //return $this->resource->toArray();
        
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'permit_number' => $this->permit_number,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'permit_qr_image' => $this->permit_qr_image,
            'permit_validity' => $this->permit_validity,
            'slug' => $this->slug,
            'starting_price' => $this->starting_price,
            'status_id' => $this->status_id,
            'status' => $this->status?->name,
            'active' => $this->active,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'delivery_date' => $this->delivery_date,
            'sale_start_date' => $this->sale_start_date,
            'completion_date' => $this->completion_date,
            'launch_date' => $this->launch_date,
            'number_of_buildings' => $this->number_of_buildings,
            'government_fee_per' => $this->government_fee_per,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'display_order' => $this->display_order,
            'meta' => $this->meta,
            'master_plan' => $this->master_plan,
            'location_id' => $this->location_id,
            'virtual_tour_url' => $this->virtual_tour_url,
            'location' => $this->whenLoaded('location', function () {
                return new LocationMiniResource($this->location);
            }),
            'developer_id' => $this->developer_id,
            'developer' => $this->whenLoaded('developer', function () {
                return new DeveloperMiniResource($this->developer);
            }),
            'amenities' => $this->whenLoaded('amenities', function () {
                return AmenityMiniResource::collection($this->amenities);
            }),
            'categories' => $this->whenLoaded('categories', function () {
                return ProjectCategoryResource::collection($this->categories);
            }),
            'paymentPlans' => $this->whenLoaded('paymentPlans', function () {
                return ProjectPaymentPlanResource::collection($this->paymentPlans);
            }),
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ?? null,
            'updated_by_id' => $this->updated_by_id ?? null,
            'updated_at' => $this->updated_at,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
        ];
        
    }
}
