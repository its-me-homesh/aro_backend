<?php

namespace App\Http\Resources\Favourite;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\User\UserMiniResource;

class FavouriteResource extends JsonResource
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
            'listing_id' => $this->listing_id,
            'external_id' => $this->external_id,
            'file_path' => $this->file_path,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', function () {
                return new UserMiniResource($this->user);
            }),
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
