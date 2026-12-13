<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class PaginationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Allow all users, adjust as needed
    }

    public function rules(): array
    {
        return [
            'itemsPerPage' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
            'searchTerm' => 'nullable|string|max:255',
            'isPaginated' => 'nullable|boolean',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
        ];
    }
}
