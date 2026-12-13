<?php

namespace App\Http\Resources\Location;

use App\Http\Resources\Type\TypeMiniResource;
use App\Http\Resources\Type\TypeResource;
use App\Http\Resources\User\UserMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LocationResource extends JsonResource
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
            'name' => $this->name,
            'short_name' => $this->short_name,
            'alias_name' => $this->alias_name,
            'slug' => $this->slug,
            'description' => $this->description,
            'level' => $this->level,
            'longitude' => $this->longitude,
            'latitude' => $this->latitude,
            'full_path' => $this->full_path,
            'full_path_json' => $this->full_path,
            'alias_full_path' => $this->alias_full_path,
            'alias_full_path_json' => $this->alias_full_path,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'banner_image_path' => $this->banner_image_path,
            'meta' => $this->meta,
            'active' => $this->active ? true : false,
            'is_match' => $this->is_match ? true : false,
            'is_data_found' => $this->is_data_found ? true : false,
            'parent_id' => $this->parent_id,
            'parent' => $this->whenLoaded('parent', function () {
                return new LocationMiniResource($this->parent);
            }),
            'external_id' => $this->external_id,
            'type_id' => $this->type_id,
            'type' => $this->whenLoaded('type', function () {
                return new TypeMiniResource($this->type);
            }),
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updated_by_id,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
        ];
    }
}
