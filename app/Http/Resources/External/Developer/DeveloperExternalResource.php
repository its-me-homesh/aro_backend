<?php

namespace App\Http\Resources\External\Developer;

use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Project\ProjectMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeveloperExternalResource extends JsonResource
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

            // 'logo_path' => $this->logo_path,
            // 'banner_path' => $this->banner_path,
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

            'trn_number' => $this->trn_number,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

        ];
    }
}
