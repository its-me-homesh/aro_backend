<?php

namespace App\Http\Resources\OfferingType;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\User\UserMiniResource;

class OfferingTypeResource extends JsonResource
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
            'model' => $this->model,
            'slug' => $this->slug,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'display_order' => $this->display_order,
            'active' => $this->active ? true : false,
            'description' => $this->description,
            'color_code' => $this->color_code,
            'icon' =>$this->icon,
            'badge' => $this->badge,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'meta' => $this->meta,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ? $this->createdBy?->id : null,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updated_by_id ? $this->updatedBy?->id: null,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
    
        ];
    }
}
