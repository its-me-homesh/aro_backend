<?php

namespace App\Http\Resources\Open\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectOpenResource extends JsonResource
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
            'name' => $this->name,
            'permit_number' => $this->permit_number,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'website_url' => $this->website_url,
            'slug' => $this->slug,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'delivery_date' => $this->delivery_date,
            'sale_start_date' => $this->sale_start_date,
            'number_of_buildings' => $this->number_of_buildings,
            'government_fee_per' => $this->government_fee_per,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'on_booking' => $this->on_booking,
            'on_construction' => $this->on_construction,
            'on_handover' => $this->on_handover,
        ];
    }
}
