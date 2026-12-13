<?php

namespace App\Http\Requests\Entity;

use Illuminate\Foundation\Http\FormRequest;

class GetEntityRequest extends FormRequest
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
            'with' => 'nullable|array',
            'filters' => 'nullable|array',
            'filters.*.field' => 'required|string',
            'filters.*.search_value' => 'nullable|string',
            'filters.*.operator' => 'nullable|string',
        ];
    }
}
