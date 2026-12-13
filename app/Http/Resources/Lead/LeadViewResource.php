<?php

namespace App\Http\Resources\Lead;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\City\CityMiniResource;
use App\Http\Resources\Location\LocationMiniResource;
use App\Http\Resources\User\UserMiniResource;
use App\Http\Resources\Medium\MediumMiniResource;
use App\Http\Resources\Source\SourceMiniResource;
use App\Http\Resources\Status\StatusMiniResource;
use App\Http\Resources\Type\TypeMiniResource;
use App\Http\Resources\Listing\ListingMiniResource;

class LeadViewResource extends JsonResource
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
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'phone' => $this->phone,
            'message' => $this->message,
            'additional_mobile' => $this->additional_mobile,
            'additional_email' => $this->additional_email,
            'whatsapp' => $this->whatsapp,
            'date_of_birth' => $this->date_of_birth,
            'passport_number' => $this->passport_number,
            'passport_expiry' => $this->passport_expiry,
            'gender' => $this->gender,
            'is_archived' => $this->is_archived ? true : false,
            'nationality_id' => $this->nationality_id,
            'nationality' => $this->whenLoaded('nationality', function () {
                return new CountryMiniResource($this->nationality);
            }),
            'country_id' => $this->country_id,
            'country' => $this->whenLoaded('country', function () {
                return new CountryMiniResource($this->country);
            }),
            'minimum_budget' => $this->minimum_budget,
            'maximum_budget' => $this->maximum_budget,
            'state_id' => $this->state_id,
            'state' => $this->whenLoaded('state', function () {
                return new StateMiniResource($this->state);
            }),
            'city_id' => $this->city_id,
            'city' => $this->whenLoaded('city', function () {
                return new CityMiniResource($this->city);
            }),
            'entity_id' => $this->entity_id,

            'languages' => $this->whenLoaded('languages', $this->languages),
            // ' => $this->company,
            'meta' => json_decode($this->meta, true),
            'tags' => $this->whenLoaded('tags', function () {
                return $this->tags->pluck('name') ?? null;
            }),
            // 'events' => $this->whenLoaded('events', function () {
            //     return EventResource::collection($this->events);
            // }),
            'active' => $this->active ? true : false,
            'types' => $this->whenLoaded('types', function () {
                return TypeMiniResource::collection($this->types);
            }),
            'locations' => $this->whenLoaded('locations', function () {
                return LocationMiniResource::collection($this->locations);
            }),
            'preferences' => $this->whenLoaded('preferences', function () {
                return $this->preferences;
            }),
            'contact_method' => $this->contact_method, // Added field from migration
            'lead_type' => $this->lead_type, // Added field from migration
            'finance' => $this->finance, // Added field from migration
            'status' => $this->whenLoaded('status', function () {
                return new StatusMiniResource($this->status);
            }),
            'source' => $this->whenLoaded('source', function () {
                return new SourceMiniResource($this->source);
            }),
            'user_id' => $this?->user?->id,
            'user' => $this->whenLoaded('user', function () {
                return UserMiniResource::make($this->user);
            }),
            'medium_id' => $this->medium_id ?? null,
            'medium' => $this->whenLoaded('medium', function () {
                return new MediumMiniResource($this->medium);
            }),
            'listing_id' => $this->listing_id,
            'listing' =>  $this->whenLoaded('listing', function () {
               return new ListingMiniResource($this->listing);
            }),
            'status_id' => $this->status_id ?? null,
            'source_id' => $this->source_id ?? null,
            'created_at' => $this->created_at,
            'created_by_id' => $this->createdBy->id ?? null,
            'updated_by_id' => $this->updatedBy->id ?? null,
            'updated_at' => $this->updated_at,
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'user' => $this->whenLoaded('user', function () {
                return new UserMiniResource($this->user);
            }),
        ];
    }
}
