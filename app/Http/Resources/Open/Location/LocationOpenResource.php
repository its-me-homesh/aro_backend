<?php

namespace App\Http\Resources\Open\Location;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LocationOpenResource extends JsonResource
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
            'short_name' => $this->short_name,
            'alias_name' => $this->alias_name,
            'description' => $this->description,
            'longitude' => $this->longitude,
            'latitude' => $this->latitude,
            'full_path' => $this->full_path,
            'banner_image_path' => $this->banner_image_path,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
        ];
    }
}
