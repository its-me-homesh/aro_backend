<?php

namespace App\Http\Requests\Lead;

use App\Models\Entity;
use App\Models\ModuleSetting;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Permission;

class UpdateLeadRequest extends FormRequest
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
            'uuid' => 'required|exists:leads,uuid',
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:100',
            'mobile' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:100',
            'whatsapp' => 'nullable|string|max:100',
            'additional_mobile' => 'nullable|string|max:100',
            'additional_email' => 'nullable|email|max:100',
            'company' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date',
            'passport_number' => 'nullable|string|max:100',
            'passport_expiry' => 'nullable|date',
            'gender' => 'nullable|in:Male,Female,Other',
            'minimum_budget' => 'nullable|integer',
            'maximum_budget' => 'nullable|integer',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'source_id' => 'nullable|exists:sources,id',
            'status_id' => 'nullable|exists:statuses,id',
            'medium_id' => 'nullable|exists:mediums,id',
            'entity' => 'nullable|exists:entities,slug',
            'nationality_id' => 'nullable|exists:countries,id',
            'offering_type_id' => 'nullable|exists:offering_types,id',
            'lead_type' => 'nullable|in:General,Listing,Campaign',
            'contact_method' => 'nullable|in:Call,Email,WhatsApp',
            'finance' => 'nullable|in:Cash,Mortgage,Mortgage Approved',
            'divisions' => 'nullable|in:off_plan,secondary_sale,rental,holiday_home',
            'is_archived' => 'nullable|boolean',
            'meta' => 'nullable|json',
            'score_meta' => 'nullable|json',
            'active' => 'nullable|boolean',
            'user_id' => 'nullable|exists:users,id',
            'note' => 'nullable',
            'message' => 'nullable',
            'languages' => 'nullable|array',
            'languages.*' => 'required|exists:languages,id',
            'listing_id' => 'nullable|exists:listings,id',
        ];
    }
}
