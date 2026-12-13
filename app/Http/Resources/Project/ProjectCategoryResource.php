<?php

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Category\CategoryMiniResource;
use App\Http\Resources\Project\ProjectCategoryBedResource;

class ProjectCategoryResource extends JsonResource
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
            'category_id' => $this->category_id,
            'name' => $this->category->name,
            'beds' => ProjectCategoryBedResource::collection($this->beds),
        ];
    }
}
