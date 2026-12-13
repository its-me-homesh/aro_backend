<?php

namespace App\Http\Resources\Developer;

use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Project\ProjectMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeveloperResource extends JsonResource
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
            'source' => $this->source,
            'slug' => $this->slug,
            'full_name' => $this->full_name,
            'website_url' => $this->website_url,
            'address' => $this->address,
            'address_line_2' => $this->address_line_2,
            'contact_no' => $this->contact_no,
            'contact_email' => $this->contact_email,
            'main_developer' => $this->main_developer,
            'status' => $this->status,
            'description' => $this->description,
            'image_path' => $this->image_path,
            'thumbnail_image_path' => $this->thumbnail_image_path,
            'banner_image_path' => $this->banner_image_path,
            'banner_path' => $this->banner_path,
            'display_order' => $this->display_order,
            //'meta' => json_decode($this->meta),
            'active' => $this->active ? true : false,
            'po_box' => $this->po_box,

            'state' => $this->whenLoaded('state', function () {
                return new StateMiniResource($this->state);
            }),

            'country' => $this->whenLoaded('country', function () {
                return new CountryMiniResource($this->country);
            }),
            'projects' => $this->whenLoaded('projects', function () {
               return ProjectMiniResource::collection($this->projects);
            }),
            'trn_number' => $this->trn_number,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ?? null,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_by_id' => $this->updated_by_id ?? null,
            'updated_at' => $this->updated_at,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),

        ];
    }
}
