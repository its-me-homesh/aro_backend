<?php

namespace App\Http\Resources\Open\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserOpenResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'first_name' => $this->last_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'designation' => $this->designation,
            'mobile' => $this->mobile,
        ];
    }
}
