<?php

namespace App\Http\Resources\Open\Developer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeveloperOpenResource extends JsonResource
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
            'full_name' => $this->full_name,
            'website_url' => $this->website_url,
            'address' => $this->address,
            'address_line_1' => $this->address_line_1,
            'address_line_2' => $this->address_line_2,
            'banner_image_path' => $this->banner_image_path,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'main_developer' => $this->main_developer,
            'po_box' => $this->po_box,
        ];
    }
}
