<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class StoreListingRequest extends FormRequest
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
            'entity' => 'required|exists:entities,slug',
            'price' => 'nullable',
            'bath_id' => 'nullable|exists:baths,id',
            'bed_id' => 'nullable|exists:beds,id',
            'location_id' => 'nullable|exists:locations,id',
            'category_id' => 'nullable|exists:categories,id',
            'project_id' => 'nullable|exists:projects,id',
            'built_size' => 'nullable',
            'unit_number' => 'required',
            'user_id' => 'required|exists:users,id',
            'permit_number' => 'nullable|string|max:100',
            'permit_issue_date' => 'nullable|date',
            'permit_expiry_date' => 'nullable|date',
            'permit_qr_image' => 'nullable',
            'permit_validity' => 'nullable|boolean',
        ];
    }
}
