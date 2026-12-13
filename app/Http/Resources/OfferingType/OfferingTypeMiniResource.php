<?php

namespace App\Http\Resources\OfferingType;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferingTypeMiniResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'display_order' => $this->display_order,
            'active' => $this->active ? true : false,
        ];
    }
}
