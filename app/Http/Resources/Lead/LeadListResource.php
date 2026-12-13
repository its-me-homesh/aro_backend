<?php

namespace App\Http\Resources\Lead;

use App\Http\Resources\Country\CountryMiniResource;
use App\Http\Resources\Medium\MediumMiniResource;
use App\Http\Resources\OfferingType\OfferingTypeMiniResource;
use App\Http\Resources\Source\SourceMiniResource;
use App\Http\Resources\State\StateMiniResource;
use App\Http\Resources\Status\StatusMiniResource;
use App\Http\Resources\User\UserMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadListResource extends JsonResource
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
            'email' => $this->email,
            'mobile' => $this->mobile,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'additional_mobile' => $this->additional_mobile,
            'additional_email' => $this->additional_email,
            'company' => $this->company,
            'date_of_birth' => $this->date_of_birth,
            'minimum_budget' => $this->minimum_budget,
            'maximum_budget' => $this->maximum_budget,
            'passport_number' => $this->passport_number,
            'passport_expiry' => $this->passport_expiry,
            'gender' => $this->gender,
            'is_archived' => $this->is_archived,
            'source' => $this->whenLoaded('source', function () {
                return new SourceMiniResource($this->source);
            }),
            'status' => $this->whenLoaded('status', function () {
                return new StatusMiniResource($this->status);
            }),
            'medium' => $this->whenLoaded('medium', function () {
                return new MediumMiniResource($this->medium);
            }),
            'meta' => $this->meta,
            'note' => $this->note,
            'message' => $this->message,
            'score_meta' => $this->score_meta,
            'active' => $this->active,
            'user' => $this->whenLoaded('user', function () {
                return new UserMiniResource($this->user);
            }),
            'offering_type' => $this->whenLoaded('offeringType', function () {
                return new OfferingTypeMiniResource($this->offeringType);
            }),
            'lead_type' => $this->lead_type,
            'contact_method' => $this->contact_method,
            'finance' => $this->finance,
            'country' => $this->whenLoaded('country', function () {
                return new CountryMiniResource($this->country);
            }),
            'nationality' => $this->whenLoaded('nationality', function () {
                return new CountryMiniResource($this->nationality);
            }),
            'city' => $this->whenLoaded('city', function () {
                return new CountryMiniResource($this->city);
            }),
            'state' => $this->whenLoaded('state', function () {
                return new StateMiniResource($this->state);
            }),
            'createdBy' => $this->whenLoaded('createdBy', function () {
                return new UserMiniResource($this->createdBy);
            }),
            'updatedBy' => $this->whenLoaded('updatedBy', function () {
                return new UserMiniResource($this->updatedBy);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => $this->whenLoaded('user', function () {
                return new UserMiniResource($this->user);
            }),
        ];
    }
}
