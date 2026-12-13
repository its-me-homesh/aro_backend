<?php

namespace App\Http\Requests\Project\Category;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectCategoryRequest extends FormRequest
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
            'id' => 'required|exists:project_categories,id',
            'category_id' => 'required|exists:categories,id',
            'bed_id' => 'required|exists:beds,id',
            'items' => 'nullable|array',
            'items.*.id' => 'nullable|exists:project_category_bed_groups,id',
            'items.*.type' => 'required|string',
            'items.*.area' => 'nullable',
            'items.*.price' => 'nullable', 
            'items.*.floor_plan' => 'nullable' 
        ];
    }
}
