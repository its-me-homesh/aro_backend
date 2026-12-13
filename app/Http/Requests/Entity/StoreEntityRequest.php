<?php

namespace App\Http\Requests\Entity;

use App\Models\ModuleSetting;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StoreEntityRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'legal_name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'licences_number' => 'nullable|string',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'email' => 'required|email|max:100',
            'phone_number' => 'nullable|string|max:100',
            'office_address' => 'nullable|string',
            'start_date' => 'nullable|string',
            'end_date' => 'nullable|string',
            'website_link' => 'nullable|string',
            'logo_path' => 'nullable|json',
            'banner_path' => 'nullable|json',
            'display_order' => 'nullable|integer',
            'meta' => 'nullable|json',
            'parent_id' => 'nullable|exists:entities,id',
            'head_user_id' => 'nullable|exists:users,id',
            'active' => 'nullable|boolean'
        ];
    }
}
