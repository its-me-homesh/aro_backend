<?php

namespace App\Http\Resources\External\Developer;

use App\Http\Resources\InvoiceTemplate\InvoiceTemplateMiniResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeveloperMiniExternalResource extends JsonResource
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
            'slug' => $this->slug,
            'full_name' => $this->full_name,
            'main_developer' => $this->main_developer,
            'logo_path' => $this->logo_path,
            'status' => $this->status,
            'active' => $this->active ? true : false,
        ];
    }
}
