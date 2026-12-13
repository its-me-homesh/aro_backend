<?php

namespace App\Http\Requests\Favourite;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFavouriteRequest extends FormRequest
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
            'listing_id' => 'nullable|integer|exists:listings,id',
            'external_id' => 'nullable|string|max:255',
            'external_url' => 'nullable|string|max:500',
            'user_id' => 'nullable|integer|exists:users,id'
        ];
    }
}
