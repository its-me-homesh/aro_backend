<?php

namespace App\Http\Resources\Type;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TypeMiniResource extends JsonResource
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
            'color_code' => $this->color_code,
            'model' => $this->model,
            'parent' => $this->whenLoaded('parent', function () {
                return new TypeMiniResource($this->parent);
            }),
        ];
    }
}
