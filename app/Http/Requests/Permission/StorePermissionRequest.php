<?php

namespace App\Http\Requests\Permission;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissionRequest extends FormRequest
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
            'id' => 'nullable|exists:permissions,id',
            'name' => 'required|string|max:255|unique:permissions,name',
            'group' => 'required|string|max:255',
            'entity' => 'required|string|exists:entities,slug',
            'label' => 'required|string|max:255',
            'module' => 'required|string|max:255',
        ];
    }
}
