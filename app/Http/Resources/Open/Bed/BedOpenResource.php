<?php

namespace App\Http\Resources\Open\Bed;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BedOpenResource extends JsonResource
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
