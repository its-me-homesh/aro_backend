<?php

namespace App\Http\Resources\Open\Amenity;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AmenityOpenResource extends JsonResource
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
            'description' => $this->description,
            'banner_image_path' => $this->banner_image_path,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
        ];
    }
}
