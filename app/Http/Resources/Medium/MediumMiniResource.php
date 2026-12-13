<?php

namespace App\Http\Resources\Medium;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediumMiniResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //return parent::toArray($request);
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'model' => $this->model,
            'display_order' => $this->display_order,
            'active' => $this->active,
            'entity_id' => $this->entity_id
        ];
    }
}
