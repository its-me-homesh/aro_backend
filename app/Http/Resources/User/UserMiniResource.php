<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserMiniResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'user_type' => $this->user_type,
            'image_path' => $this->image_path,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'whatsapp' => $this->whatsapp,
            'entities' => $this->whenLoaded('entities', function () {
                return $this->entities->map(function ($entity) {
                    return [
                        'id' => $entity->id,
                        'uuid' => $entity->uuid,
                        'name' => $entity->name,
                        'legal_name' => $entity->legal_name,
                        'slug' => $entity->slug,
                        'logo_path' => $entity->logo_path
                       
                    ];
                });
            }),
        ];
    }
}
