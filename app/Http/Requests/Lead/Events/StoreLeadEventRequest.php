<?php

namespace App\Http\Requests\Lead\Events;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadEventRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'start_date_time' => 'nullable|date',
            'end_date_time' => 'nullable|date',
            'reminder_date_time' => 'nullable|date',
            'reminder' => 'nullable|string|max:100',
            'meta' => 'nullable|json',
            'active' => 'boolean',
            'type' => 'string',
            'color_code' => 'nullable|string|max:15',
            'guest_permission' => 'nullable|in:Modify event,Invite others,See guest list,View record',
            'type_id' => 'nullable|exists:types,id',
            'user_id' => 'nullable|exists:users,id',
            'users' => 'nullable|array',
            'status_id' => 'nullable|exists:statuses,id',
            'entity' => 'required|exists:entities,slug',
        ];
    }
}
