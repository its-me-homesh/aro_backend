<?php

namespace App\Http\Requests\User;

use App\Models\ModuleSetting;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
            'title' => 'nullable|in:Mr.,Mrs.,Ms.,Miss.,Dr.,Prof.,HH.',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:100',
            'designation' => 'nullable|string|max:100',
            'additional_email' => 'nullable|email|max:100',
            'mobile' => 'required|string|max:100',
            'additional_mobile' => 'nullable|string|max:100',
            'whatsapp' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date',
            'passport_expiry' => 'nullable|date',
            'gender' => 'nullable|in:Male,Female,Other',
            'tg_username' => 'nullable|string',
            'tg_chat_id' => 'nullable|string',
            'bio' => 'nullable|string',
            'license_no' => 'nullable|string',
            'thumbnail_image_path' => 'nullable',
            'image_path' => 'nullable|string',
            'banner_image_path' => 'nullable|string',
            'parent_id' => 'nullable|exists:users,id',
            'country_id' => 'nullable|exists:countries,id',
            'nationality_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'department_id' => 'nullable|exists:departments,id',
            'public_profile_id' => 'nullable|exists:users,id',
            'api_access' => 'nullable|boolean',
            'active' => 'nullable|boolean',
            'meta' => 'nullable|json',
            'languages' => 'nullable|array',
            'entities' => 'required|array',
            'entities.*' => 'required|exists:entities,id',
            'languages' => 'nullable|array',
            'languages.*' => 'nullable|exists:languages,id',
            'roles' => 'required|array',
            'roles.*' => 'required|exists:roles,id',
            'file' =>   'nullable|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
            'password' => ['nullable', 'min:8', 'confirmed'],
        ];
    }
}
