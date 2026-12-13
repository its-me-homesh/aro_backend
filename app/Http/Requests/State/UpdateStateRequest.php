<?php

namespace App\Http\Requests\State;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStateRequest extends FormRequest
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
            'uuid' => 'required|exists:states,uuid',
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            "country_code" =>'required|string|max:255',
            "iso3" => 'required|string|max:255',
            "iso2" => 'required|string|max:255',
        ];
    }
}
