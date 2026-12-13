<?php

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectPaymentPlanItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //return parent::toArray($request);
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'milestone' => $this->milestone,
            'property_value' => $this->property_value,
            'payment_date' => $this->payment_date,
            'details' => ProjectPaymentPlanItemDetailResource::collection($this->details)
        ];
    }
}
