<?php

namespace App\Http\Resources\Download;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DownloadMiniResource extends JsonResource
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
            'file_url' => $this->file_url,
            'user_id' => $this->user_id,
            'listing_id' => $this->listing_id,
            'external_id' => $this->external_id,
            'created_at' => $this->created_at,
        ];
    }
}
