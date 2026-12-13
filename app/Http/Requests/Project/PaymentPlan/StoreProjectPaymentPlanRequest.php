<?php

namespace App\Http\Requests\Project\PaymentPlan;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectPaymentPlanRequest extends FormRequest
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
            'name' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.milestone' => 'nullable|string',
            'items.*.property_value' => 'nullable|numeric',
            'items.*.payment_date' => 'nullable|date',
            'items.*.details' => 'nullable|array',
            'items.*.details.*.description' => 'nullable',
            'items.*.details.*.percentage' => 'nullable',
        ];
    }
}
