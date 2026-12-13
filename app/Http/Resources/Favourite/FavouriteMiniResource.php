<?php

namespace App\Http\Resources\Favourite;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FavouriteMiniResource extends JsonResource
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
            'external_id' => $this->external_id,
            'external_url' => $this->external_url,
            'listing_id' => $this->listing_id,
            'user_id' => $this->user_id,
        ];
    }
}
