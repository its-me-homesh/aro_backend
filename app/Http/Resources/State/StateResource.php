<?php

namespace App\Http\Resources\State;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\User\UserMiniResource;

class StateResource extends JsonResource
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
            'country' => $this->country?->iid,
            'country_code' => $this->country_code,
            'country' => $this->whenLoaded('country', function () {
                return new CountryMiniResource($this->country);
            }),
            'fips_code' => $this->fips_code,
            'iso2' => $this->iso2,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'flag' => $this->flag,
            'wikiDataId' => $this->wikiDataId,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id,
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
