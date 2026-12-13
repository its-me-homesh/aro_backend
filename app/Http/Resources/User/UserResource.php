<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Role\RoleResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Models\Entity;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource; // Get the actual User model

        // Determine which entities to return
        if ($user->hasRole('Super Admin')) {
            $entities = Entity::where('active', true)->get();
        } else {
            $entities = $user->entities ?? collect(); // fallback to empty if not loaded
        }

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'image_path' => $this->image_path,
            'mobile' => $this->mobile,
            'additional_mobile' => $this->additional_mobile,
            'whatsapp' => $this->whatsapp,
            'date_of_birth' => $this->date_of_birth,
            'passport' => $this->passport,
            'passport_expiry' => $this->passport_expiry,
            'is_archived' => $this->is_archived ? true : false,
            'nationality_id' => $this->nationality_id,
            'nationality' => $this->whenLoaded('nationality', function () {
                return new CountryMiniResource($this->nationality);
            }),
            'user_type' => $this->user_type,
            'gender' => $this->gender,
            'meta' => json_decode($this->meta, true),
            'active' => $this->active ? true : false,
            'created_by_id' => $this->created_by_id,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'documents' => $this->whenLoaded('documents', function () {
                return $this->documents;
            }),
            'media' => $this->whenLoaded('media', function () {
                return $this->media;
            }),
            'entities' => $entities->map(function ($entity) {
                return [
                    'id' => $entity->id,
                    'uuid' => $entity->uuid,
                    'name' => $entity->name,
                    'legal_name' => $entity->legal_name,
                    'slug' => $entity->slug,
                    'logo_path' => $entity->logo_path,
                    'color_code' => $entity->color_code,
                    'ref_number' => $entity->ref_number,
                    'fetch_listings_through_xml' => $entity->fetch_listings_through_xml,
                ];
            }),
            'parent_id' => $this->parent_id ? $this->parent?->id : null,
            'languages' => $this->whenLoaded('languages', $this->languages),
            'role' => $this->getRoleNames()->first(),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            //'roles' => $this->roles,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ?? null,
            'updated_by_id' => $this->updated_by_id ?? null,
            'updated_at' => $this->updated_at,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'aro_id' => $this->aro_id ?? null,
        ];
    }
}
