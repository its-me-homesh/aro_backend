<?php

namespace App\Http\Resources\Bath;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BathMiniResource extends JsonResource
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
            'display_order' => $this->display_order,
            'active' => $this->active ? true : false,
        ];
    }
}
