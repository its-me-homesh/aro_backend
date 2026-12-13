<?php

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Project\ProjectCategoryBedGroupResource;
class ProjectCategoryBedResource extends JsonResource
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
            'bed_id' => $this->bed_id,
            'name' => $this->bed->name,
            'items' => ProjectCategoryBedGroupResource::collection($this->groups)
        ];
        
    }
}
