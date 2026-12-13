<?php

namespace App\Http\Resources\Amenity;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Type\TypeMiniResource;

class AmenityResource extends JsonResource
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
            'description' => $this->description,
            'color_code' => $this->color_code,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'display_order' => $this->display_order,
            'type_id' => $this->type?->uuid,
            'type' => $this->whenLoaded('type', function () {
                return new TypeMiniResource($this->type);
            }),
            'meta' => $this->meta,
            'active' => $this->active ? true : false,
            'active' => $this->active ? true : false,
            'created_at' => $this->created_at,
            'created_by_id' => $this->createdBy?->id,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updatedBy?->id,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
        ];
    }
}
