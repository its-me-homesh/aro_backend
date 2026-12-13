<?php

namespace App\Http\Requests\Developer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeveloperRequest extends FormRequest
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
            'uuid' => 'required|exists:developers,uuid',
            'name' => ['required','string','max:255',Rule::unique('developers', 'name')->whereNull('deleted_at')->ignore($this->route('developer'), 'uuid')],
            'full_name' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:255',
            'address' => 'nullable|string|max:255',
            'address_line_1' => 'nullable|string',
            'address_line_2' => 'nullable|string',
            'contact_no' => 'nullable|string|max:255',
            'contact_email' => 'nullable|string|max:255',
            'main_developer' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:Live,Pending,Inactive',
            'description' => 'nullable|string|max:255',
            'contract_end_date' => 'nullable|date',
            'color_code' => 'nullable|string',
            'icon' => 'nullable|string',
            'badge' => 'nullable|string',
            'thumbnail_image_path' => 'nullable|string',
            'image_path' => 'nullable|string',
            'banner_image_path' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'meta' => 'nullable|json',
            'active' => 'nullable|boolean',
            'po_box' => 'nullable|max:255',
            'city_id' => 'nullable|exists:cities,id',
            'state_id' => 'nullable|exists:states,id',
            'country_id' => 'nullable|exists:countries,id',
            'trn_number' => 'nullable|max:255',
            'file' =>   'nullable|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
        ];
    }
}
