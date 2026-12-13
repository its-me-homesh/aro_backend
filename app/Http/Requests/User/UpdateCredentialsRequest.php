<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
class UpdateCredentialsRequest extends FormRequest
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
            'uuid' => 'required|exists:users,uuid',
            // 'current_password' => 'required',
            'password' => ['required', 'min:8', 'confirmed'],
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->sometimes('current_password', 'required', function () {
            return !auth()->user()?->hasRole('Super Admin');
        });
    }
}
