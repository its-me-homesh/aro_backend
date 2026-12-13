<?php

namespace App\Http\Resources\City;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\User\UserMiniResource;

class CityResource extends JsonResource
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
            'state_id' => $this->state_id ? $this->state?->id : null,
            'state_code' => $this->state_code,
            'country_id' => $this->country_id ? $this->country?->id : null,
            'country_code' => $this->country_code,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'flag' => $this->flag,
            'status' => $this->status,
            'wikiDataId' => $this->wikiDataId,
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
