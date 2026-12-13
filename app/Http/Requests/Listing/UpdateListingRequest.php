<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateListingRequest extends FormRequest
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
            
                "meta" => "nullable|json",
                "entity" => "nullable|exists:entities,slug",
                "uuid" => "required|exists:listings,uuid",
                "price" => "nullable|integer",
                "state" => "nullable|in:Live,Pocket,Developer",
                "title" => "nullable|max:255",
                "views" => "nullable|array",
                'views.*' => 'integer|exists:views,id',
                "bed_id" => "nullable|exists:beds,id",
                "photos" => "nullable|array",
                "status" => "nullable|string|in:Draft,Unpublished,Published,Pending,Pending Unpublished",
                "bath_id" => "nullable|exists:baths,id",
                "cheques" => "nullable|integer",
                "portals" => "nullable|array",
                "purpose" => "nullable|in:Rent,Sale",
                "user_id" => "nullable|exists:users,id",
                "parkings" => "nullable|integer",
                "amenities" => "nullable|array",
                'amenities.*' => 'integer|exists:amenities,id',
                "documents" => "nullable|array",
                "furnished" => "nullable|in:Furnished,Semi-Furnished,Unfurnished",
                "plot_size" => "nullable|numeric",
                "size_unit" => "nullable|in:Sqft,Sqm",
                "source_id" => "nullable|exists:sources,id",
                "video_url" => "nullable|string|max:255|url",
                "built_size" => "nullable|numeric",
                "built_year" => "nullable|integer",
                "contact_id" => "nullable|exists:contacts,uuid",
                "hide_price" => "boolean",
                "meta_title" => "nullable|string|max:255",
                "project_id" => "nullable|exists:projects,id",
                "short_link" => "nullable|string|max:255|url",
                "category_id" => "nullable|exists:categories,id",
                "description" => "nullable|string",
                "is_archived" => "boolean",
                "is_featured" => "boolean",
                "is_exclusive" => "boolean",
                "exclusive_start_date" => "nullable|date",
                "exclusive_end_date" => "nullable|date",
                "contract_start_date" => "nullable|date",
                "contract_end_date" => "nullable|date",
                "location_id" => "nullable|exists:locations,id",
                "unit_number" => "nullable|string|max:100",
                "developer_id" => "nullable|exists:developers,id",
                "floor_number" => "nullable|integer",
                "occupancy_id" => "nullable|exists:occupancies,id",
                "view_360_url" => "nullable|string|max:255|url",
                "marketed_by_id" => "nullable|exists:users,uuid",
                "payment_method" => 'nullable|in:Cash,Installments,"Cash, Installments"',
                "referred_by_id" => "nullable|exists:users,uuid",
                "price_frequency" => "nullable|in:Yearly,Monthly,Weekly,Daily",
                "service_charges" => "nullable|integer",
                "building_stories" => "nullable|integer",
                "meta_description" => "nullable|string",
                "villa_type" => "nullable|string",
                "availability_date" => "nullable|date",
                "completion_status" => 'nullable|in:Ready Primary,Ready Secondary,Off-Plan Primary,Off-Plan Secondary',
                "title_deed_number" => "nullable|string|max:100",
                "down_payment_price" => "nullable|integer",
                'note' => 'nullable',
                'permit_number' => 'nullable|string|max:100',
                'permit_issue_date' => 'nullable|date',
                'permit_expiry_date' => 'nullable|date',
                'permit_qr_image' => 'nullable',
                'permit_validity' => 'nullable|boolean',
            
        ];
    }
}
