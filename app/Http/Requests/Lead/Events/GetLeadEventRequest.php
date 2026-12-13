<?php

namespace App\Http\Requests\Lead\Events;

use Illuminate\Foundation\Http\FormRequest;

class GetLeadEventRequest extends FormRequest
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
            'type_id' => 'nullable|exists:types,id',
            'term' => 'nullable|string',
            'entity' => 'nullable|exists:entities,slug',
        ];
    }
}
