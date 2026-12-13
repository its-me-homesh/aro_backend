<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class StoreListingNoteRequest extends FormRequest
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
            'uuid' => 'required|exists:listings,uuid',
            'entity' => 'nullable|exists:entities,slug',
            'note' => 'required|string',
            'file' =>   'nullable|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
        ];
    }
}
