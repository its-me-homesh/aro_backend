<?php

namespace App\Http\Resources\Lead;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Category\CategoryMiniResource;
use App\Http\Resources\Location\LocationMiniResource;
class LeadPreferenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'minimum_budget' => $this->minimum_budget,
            'maximum_budget' => $this->maximum_budget,
            'minimum_beds' => $this->minimum_beds,
            'maximum_beds' =>  $this->maximum_beds,
            'minimum_baths' => $this->minimum_baths,
            'maximum_baths' => $this->maximum_baths,
            'minimum_area' => $this->minimum_area,
            'maximum_area' => $this->maximum_area,
            'purpose' => $this->purpose,
            'category_id' => $this->category_id,

            'category' => $this->whenLoaded('category', function () {
                return new CategoryMiniResource($this->category);
            }),
            'locations' => $this->whenLoaded('locations', function () {
                return LocationMiniResource::collection($this->locations);
            }),

            'note' => $this->note,
            'meta' => $this->meta,
            'created_by_id' => $this->created_by_id,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id->id ?? null,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_by_id' => $this->updated_by_id->id ?? null,
            'updated_at' => $this->updated_at,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'updated_by_id' => $this->updated_by_id
        ];
    }
}
