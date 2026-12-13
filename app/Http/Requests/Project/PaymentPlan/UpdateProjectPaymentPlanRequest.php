<?php

namespace App\Http\Requests\Project\PaymentPlan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectPaymentPlanRequest extends FormRequest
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
            'id' => 'required|exists:project_payment_plans,id',
            'name' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:project_payment_plan_items,id',
            'items.*.milestone' => 'nullable|string',
            'items.*.property_value' => 'nullable|numeric',
            'items.*.payment_date' => 'nullable|date',
            'items.*.details' => 'nullable|array',
            'items.*.details.*.id' =>  'nullable|exists:project_payment_plan_item_details,id',
            'items.*.details.*.description' => 'nullable',
            'items.*.details.*.percentage' => 'nullable',
        ];
    }
}
