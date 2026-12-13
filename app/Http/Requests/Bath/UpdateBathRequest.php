<?php

namespace App\Http\Requests\Bath;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBathRequest extends FormRequest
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
            'uuid' => 'required|exists:baths,uuid',
            'name' => 'required|string|max:255',
        ];
    }
}
