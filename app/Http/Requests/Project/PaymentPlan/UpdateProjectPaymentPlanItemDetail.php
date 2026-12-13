<?php

namespace App\Http\Requests\Project\PaymentPlan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectPaymentPlanItemDetail extends FormRequest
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
            'id' => 'required|exists:project_payment_plan_items,id',
            'details' => 'nullable|array',
            'details.*.id' =>  'nullable|exists:project_payment_plan_item_details,id',
            'details.*.description' => 'nullable',
            'details.*.percentage' => 'nullable',
        ];
    }
}
