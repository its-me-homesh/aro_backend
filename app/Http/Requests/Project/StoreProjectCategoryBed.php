<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectCategoryBed extends FormRequest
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
            'categories' => 'required|array|min:1',
            'categories.*.id' => 'required|exists:categories,id',
            'categories.*.beds' => 'nullable|array|min:1',
            'categories.*.beds.*.id' => 'nullable||exists:beds,id',
            'categories.*.beds.*.type' => 'nullable|string|max:255',
            'categories.*.beds.*.area' => 'nullable|numeric|min:0',
            'categories.*.beds.*.price' => 'nullable|numeric|min:0',
            'categories.*.beds.*.floor_plan' => 'nullable|mimes:jpeg,png,jpg,gif,svg,pdf,xls,xlsx,docx,webp',
        ];
    }
}
