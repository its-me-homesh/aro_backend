<?php

namespace App\Http\Requests\Download;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDownloadRequest extends FormRequest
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
            'id' => 'required|exists:baths,id',
            'name' => 'required|string|max:255',
            'listing_id' => 'nullable|integer|exists:listings,id',
            'external_id' => 'nullable|string|max:255',
            'file_path' => 'required|string|max:500',
            'user_id' => 'nullable|integer|exists:users,id'
        ];
    }
}
