<?php

namespace App\Http\Resources\Entity;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\City\CityMiniResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Entity\EntityMiniResource;


class EntityResource extends JsonResource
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
            'legal_name' => $this->legal_name,
            'description' => $this->description,
            'status' => $this->status,
            'is_profile_complete' => $this->is_profile_complete,
            'slug' => $this->slug,
            'licences_number' => $this->licences_number,
            'country_id' => $this->country_id,
            'country' => $this->whenLoaded('country', function () {
                return new CountryMiniResource($this->country);
            }),
            'state_id' => $this->state_id,
            'state' => $this->whenLoaded('state', function () {
                return new StateMiniResource($this->state);
            }),
            'city_id' => $this->city_id,
            'city' => $this->whenLoaded('city', function () {
                return new CityMiniResource($this->city);
            }),
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'office_address' => $this->office_address,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'website_link' => $this->website_link,
            'logo_path' => $this->logo_path,
            'ref_number' => $this->ref_number,
            'notification_emails_for_listings' => $this->notification_emails_for_listings,
            'notification_emails_for_leads' => $this->notification_emails_for_leads,
            'fetch_listings_through_xml' => $this->fetch_listings_through_xml,
            'fetch_listings_url' => $this->fetch_listings_url,
            'color_code' => $this->color_code,
            'banner_path' => $this->banner_path,
            'watermark_url' => $this->watermark_url,
            'display_order' => $this->display_order,
            'meta' => $this->meta,
            'parent_id' => $this->parent_id,
            'parent' => $this->whenLoaded('parent', function () {
                return new EntityMiniResource($this->parent);
            }),
            'documents' => $this->whenLoaded('documents', function () {
                return $this->documents;
            }),
            'media' => $this->whenLoaded('media', function () {
                return $this->media;
            }),
            'head_user_id' => $this->head_user_id ? $this->entityHead?->id : null,
            'entityHead' => $this->whenLoaded('entityHead', function () {
                return new UserMiniResource($this->entityHead);
            }),
            'active' => $this->active,
            'created_at' => $this->created_at,
            'created_by_id' => $this->created_by_id ? $this->createdBy?->id : null,
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updated_at' => $this->updated_at,
            'updated_by_id' => $this->updated_by_id ? $this->updatedBy?->id : null,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'notifications' => $this->notifications
        ];
    }
}
