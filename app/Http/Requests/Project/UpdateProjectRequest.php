<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uuid' => 'required|exists:projects,uuid',
            "developer_id" => "required|exists:developers,id",
            'name' => 'required|string|max:100',
            'project_number' => 'nullable|string|max:255',
            'unit_no_prefix' => 'nullable|string|max:100',
            'permit_number' => 'nullable|string|max:100',
            'permit_issue_date' => 'nullable|date',
            'permit_expiry_date' => 'nullable|date',
            'permit_qr_image' => 'nullable',
            'permit_validity' => 'nullable|boolean',
            'full_name' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:100',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image_path' => 'nullable|string|max:255',
            'banner_image_path' => 'nullable|string|max:255',
            'attachment_proof' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer',
            'meta' => 'nullable',
            'completion_date' => 'nullable|date',
            'short_description' => 'nullable|string',
            'delivery_date' => 'nullable|date',
            'sale_start_date' => 'nullable|date',
            'announcement_date' => 'nullable|date',
            'booking_start_date' => 'nullable|date',
            'construction_start_date' => 'nullable|date',
            'expected_completion_date' => 'nullable|date',
            'number_of_buildings'  => 'nullable|integer',
            'government_fee_per'  => 'nullable|integer',
            'location_id' => 'nullable|exists:locations,id',
            'is_exclusive' => 'nullable|boolean',
            'starting_price' => 'nullable',
            'status' => 'nullable',
            'status_id' => 'nullable|exists:statuses,id',
            'virtual_tour_url' => 'nullable|url',
            'youtube_video_url' => 'nullable|url',
            'launch_date' => 'nullable|date',
            'during_construction_terms' => 'nullable|string',
            'active' => 'nullable|boolean',
            // 'categories' => 'nullable|array',
            // 'categories.*' => 'nullable|exists:categories,id',
            // 'amenities' => 'nullable|array',
            // 'amenities.*' => 'nullable|exists:amenities,id',
            'file' =>   'nullable|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
        ];
    }
}
