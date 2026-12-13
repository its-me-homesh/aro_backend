<?php

namespace App\Http\Resources\Open\Bath;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BathOpenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [

            'name' => $this->name,
        ];
    }
}
