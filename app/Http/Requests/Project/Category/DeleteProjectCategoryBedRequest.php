<?php

namespace App\Http\Requests\Project\Category;

use Illuminate\Foundation\Http\FormRequest;

class DeleteProjectCategoryBedRequest extends FormRequest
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
            'uuid' => 'required|exists:projects,uuid',
            'category_id' => 'required|exists:project_categories,id',
            'id' => 'required|exists:project_category_beds,id',
        ];
    }
}
