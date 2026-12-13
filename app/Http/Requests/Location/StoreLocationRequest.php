<?php

namespace App\Http\Requests\Location;

use Illuminate\Foundation\Http\FormRequest;

class StoreLocationRequest extends FormRequest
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
            'name' => 'required|string|max:150',
            'short_name' => 'nullable|string|max:150',
            'alias_name' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:255',
            'level' => 'nullable|integer',
            'longitude' => 'nullable|string|max:100',
            'latitude' => 'nullable|string|max:100',
            'full_path' => 'required|string|max:255',
            'alias_full_path' => 'nullable|string|max:255',
            'thumbnail_image_path' => 'nullable|string|max:255',
            'image_path' => 'nullable|string|max:255',
            'banner_image_path' => 'nullable|string|max:255',
            'active' => 'nullable|boolean',
            'is_data_found' => 'nullable|boolean',
            'is_match' => 'nullable|boolean',
            'parent_id' => 'nullable|exists:locations,id',
            'external_id' => 'nullable',
            'type_id' => 'nullable|exists:types,id',
        ];
    }
}
