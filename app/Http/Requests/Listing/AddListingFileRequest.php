<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class AddListingFileRequest extends FormRequest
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
            "entity" => "nullable|exists:entities,slug",
            'attachments' => 'required|array',
            'attachments.*' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
            'type_id' => 'nullable|exists:types,id',
            'type' => 'required|in:Image,Document,Floor Plan',
            'with' => 'nullable|array',
            'passwords' => 'nullable|array',
            'expiry_dates' => 'nullable|array',
            'expiry_dates.*' => 'nullable|date',
            'descriptions' => 'nullable|array',
            'descriptions.*' => 'nullable',
        ];
    }
}
