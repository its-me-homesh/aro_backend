<?php

namespace App\Http\Resources\Project;

use App\Http\Resources\Developer\DeveloperMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Developer\DeveloperResource;
use App\Http\Resources\User\UserMiniResource;

class ProjectMiniResource extends JsonResource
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
            'full_name' => $this->full_name,
            'slug' => $this->slug,
            'title' => $this->title,
            'status_id' => $this->status_id,
            'status' => $this->status?->name,
            'permit_number' => $this->permit_number,
            'permit_issue_date' => $this->permit_issue_date,
            'permit_expiry_date' => $this->permit_expiry_date,
            'permit_qr_image' => $this->permit_qr_image,
            'permit_validity' => $this->permit_validity,
            'developer' => $this->whenLoaded('developer', function () {
                return new DeveloperMiniResource($this->developer);
            }),
            'active' => $this->active ? true : false,
            'paymentPlans' => $this->whenLoaded('paymentPlans', function () {
                return ProjectPaymentPlanResource::collection($this->paymentPlans);
            }),
            'categories' => $this->whenLoaded('categories', function () {
                return ProjectCategoryResource::collection($this->categories);
            }),
        ];
    }
}
