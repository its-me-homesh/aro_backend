<?php

namespace App\Http\Resources\Language;

use App\Http\Resources\User\UserMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LanguageResource extends JsonResource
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
            'local_name' => $this->local_name,
            'code' => $this->code,
            'emoji' => $this->emoji,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
