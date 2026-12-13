<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterUserRequest extends FormRequest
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
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            // 'email' => ['required','string','email','max:255',Rule::unique('users')->whereNull('deleted_at'),],
            'password' => 'required|string|confirmed|min:8',
            'user_type' => 'required|string|in:individual,company',

            // Conditional fields if user_type is 'company'
            'entity_name' => 'nullable|required_if:user_type,company|string|max:255',
            'entity_legal_name' => 'nullable|required_if:user_type,company|string|max:255',
            'entity_email' => 'nullable|required_if:user_type,company|email|max:255',
            'entity_phone_number' => 'nullable|required_if:user_type,company|string|max:100',
            'website_link' => 'nullable|required_if:user_type,company|url|max:255',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10048',
        ];
    }
    public function messages(): array
    {
        return [
            'email.required' => 'The email field is required.',
            'email.email' => 'The email must be a valid email address.',
            'email.unique' => 'An account with this email already exists. Please try another email address.',
            'user_type.in' => 'The user type must be either individual or company.',
            'entity_name.required_if' => 'The Entity name is required when user type is company.',
            'entity_email.required_if' => 'The Entity email is required when user type is company.',
        ];
    }
}
