<?php

namespace App\Http\Requests\Lead\Preference;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadPreferenceRequest extends FormRequest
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
            'uuid' => 'required|exists:leads,uuid',
            'id' => 'nullable|exists:lead_preferences,id',
            'entity' => 'nullable|exists:entities,slug',
            'minimum_budget' => 'nullable|integer|min:0',
            'maximum_budget' => 'nullable|integer|min:0|gte:minimum_budget',
            'minimum_beds' => 'nullable|integer|min:0',
            'maximum_beds' => 'nullable|integer|min:0|gte:minimum_beds',
            'minimum_baths' => 'nullable|integer|min:0',
            'maximum_baths' => 'nullable|integer|min:0|gte:minimum_baths',
            'category_id' => 'nullable|exists:categories,id',
            'purpose' => 'nullable|in:Rent,Sale',
            'minimum_area' => 'nullable|integer|min:0',
            'maximum_area' => 'nullable|integer|min:0|gte:minimum_area',
            'note' => 'nullable|string',
            'locations' => 'nullable|array'
        ];
    }
}
