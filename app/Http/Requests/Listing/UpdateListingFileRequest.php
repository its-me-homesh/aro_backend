<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateListingFileRequest extends FormRequest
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
            'attachments' => 'required|array',
            'attachments.*.uuid' => 'required|exists:media,uuid',
            'attachments.*.display_order' => 'required|integer',
            'entity' => "nullable|exists:entities,slug",
        ];
    }
}
