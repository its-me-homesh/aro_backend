<?php

namespace App\Http\Requests\Lead\Preference;

use Illuminate\Foundation\Http\FormRequest;

class DeleteLeadPreferenceRequest extends FormRequest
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
        ];
    }
}
