<?php

namespace App\Http\Resources\Listing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingMiniResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //return parent::toArray($request);
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'entity_id' => $this->entity_id,
            'ref_number' => $this->ref_number,
            'title' => $this->title,
            'unit_number' => $this->unit_number,
            'plot_size' => $this->plot_size,
            'built_size' => $this->built_size,
            'size_unit' => $this->size_unit,
            'bath' => $this->bath,
            'bed' => $this->bed,
            'featured_thumbnail_image' => $this->featuredThumbnailImage,
            'location_id' => $this->location_id,
            'location' => $this->location,
            'starting_price' => $this->price,
            'permit_number' => $this->permit_number,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'permit_qr_image' => $this->permit_qr_image,
            'permit_validity' => $this->permit_validity,
        ];
    }
}
