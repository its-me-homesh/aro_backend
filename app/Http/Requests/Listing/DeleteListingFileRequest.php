<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class DeleteListingFileRequest extends FormRequest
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
            'entity' => 'required|exists:entities,slug',
            'type' => 'required|in:Image,Document,Floor Plan',
            'attachment_uuids' => 'required|array',
            'attachment_uuids.*' => [
                'required',
                'uuid',
                function ($attribute, $value, $fail) {
                    $type = $this->input('type'); // Correct way to access request input

                    $model = $type === 'Document'
                        ? \App\Models\Document::class
                        : \App\Models\Media::class;

                    if (! $model::where('uuid', $value)->exists()) {
                        $fail("The selected attachment UUID is invalid for type '$type'.");
                    }
                },
            ],
            'with' => 'nullable|array',
        ];
    }
}
