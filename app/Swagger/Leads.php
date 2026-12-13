<?php

namespace App\Swagger;

/**
 * @OA\PathItem(path="/leads")
 * @OA\Tag(
 *     name="Leads",
 *     description="API Endpoints for Lead Management"
 * )
 *
 * @OA\Schema(
 *     schema="UpdateLeadRequest",
 *     required={"uuid", "first_name"},
 *     @OA\Property(
 *         property="uuid",
 *         type="string",
 *         description="UUID of the lead"
 *     ),
 *     @OA\Property(
 *         property="first_name",
 *         type="string",
 *         maxLength=100,
 *         description="First name of the lead"
 *     ),
 *     @OA\Property(
 *         property="last_name",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Last name of the lead"
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Full name of the lead"
 *     ),
 *     @OA\Property(
 *         property="email",
 *         type="string",
 *         format="email",
 *         nullable=true,
 *         maxLength=100,
 *         description="Email address"
 *     ),
 *     @OA\Property(
 *         property="mobile",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Mobile number"
 *     ),
 *     @OA\Property(
 *         property="phone",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Phone number"
 *     ),
 *     @OA\Property(
 *         property="whatsapp",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="WhatsApp number"
 *     ),
 *     @OA\Property(
 *         property="additional_mobile",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Additional mobile number"
 *     ),
 *     @OA\Property(
 *         property="additional_email",
 *         type="string",
 *         format="email",
 *         nullable=true,
 *         maxLength=100,
 *         description="Additional email address"
 *     ),
 *     @OA\Property(
 *         property="company",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Company name"
 *     ),
 *     @OA\Property(
 *         property="date_of_birth",
 *         type="string",
 *         format="date",
 *         nullable=true,
 *         description="Date of birth"
 *     ),
 *     @OA\Property(
 *         property="passport_number",
 *         type="string",
 *         nullable=true,
 *         maxLength=100,
 *         description="Passport number"
 *     ),
 *     @OA\Property(
 *         property="passport_expiry",
 *         type="string",
 *         format="date",
 *         nullable=true,
 *         description="Passport expiry date"
 *     ),
 *     @OA\Property(
 *         property="gender",
 *         type="string",
 *         enum={"Male", "Female", "Other"},
 *         nullable=true,
 *         description="Gender"
 *     ),
 *     @OA\Property(
 *         property="minimum_budget",
 *         type="integer",
 *         nullable=true,
 *         description="Minimum budget"
 *     ),
 *     @OA\Property(
 *         property="maximum_budget",
 *         type="integer",
 *         nullable=true,
 *         description="Maximum budget"
 *     ),
 *     @OA\Property(
 *         property="country_id",
 *         type="integer",
 *         nullable=true,
 *         description="Country ID"
 *     ),
 *     @OA\Property(
 *         property="state_id",
 *         type="integer",
 *         nullable=true,
 *         description="State ID"
 *     ),
 *     @OA\Property(
 *         property="city_id",
 *         type="integer",
 *         nullable=true,
 *         description="City ID"
 *     ),
 *     @OA\Property(
 *         property="source_id",
 *         type="integer",
 *         nullable=true,
 *         description="Source ID"
 *     ),
 *     @OA\Property(
 *         property="status_id",
 *         type="integer",
 *         nullable=true,
 *         description="Status ID"
 *     ),
 *     @OA\Property(
 *         property="medium_id",
 *         type="integer",
 *         nullable=true,
 *         description="Medium ID"
 *     ),
 *     @OA\Property(
 *         property="entity",
 *         type="string",
 *         nullable=true,
 *         description="Entity slug"
 *     ),
 *     @OA\Property(
 *         property="nationality_id",
 *         type="integer",
 *         nullable=true,
 *         description="Nationality ID"
 *     ),
 *     @OA\Property(
 *         property="offering_type_id",
 *         type="integer",
 *         nullable=true,
 *         description="Offering type ID"
 *     ),
 *     @OA\Property(
 *         property="lead_type",
 *         type="string",
 *         enum={"General", "Listing", "Campaign"},
 *         nullable=true,
 *         description="Lead type"
 *     ),
 *     @OA\Property(
 *         property="contact_method",
 *         type="string",
 *         enum={"Call", "Email", "WhatsApp"},
 *         nullable=true,
 *         description="Preferred contact method"
 *     ),
 *     @OA\Property(
 *         property="finance",
 *         type="string",
 *         enum={"Cash", "Mortgage", "Mortgage Approved"},
 *         nullable=true,
 *         description="Finance type"
 *     ),
 *     @OA\Property(
 *         property="divisions",
 *         type="string",
 *         enum={"off_plan", "secondary_sale", "rental", "holiday_home"},
 *         nullable=true,
 *         description="Division type"
 *     ),
 *     @OA\Property(
 *         property="is_archived",
 *         type="boolean",
 *         nullable=true,
 *         description="Archive status"
 *     ),
 *     @OA\Property(
 *         property="meta",
 *         type="object",
 *         nullable=true,
 *         description="Additional metadata"
 *     ),
 *     @OA\Property(
 *         property="score_meta",
 *         type="object",
 *         nullable=true,
 *         description="Score metadata"
 *     ),
 *     @OA\Property(
 *         property="active",
 *         type="boolean",
 *         nullable=true,
 *         description="Active status"
 *     ),
 *     @OA\Property(
 *         property="user_id",
 *         type="integer",
 *         nullable=true,
 *         description="User ID"
 *     ),
 *     @OA\Property(
 *         property="note",
 *         type="string",
 *         nullable=true,
 *         description="Additional notes"
 *     ),
 *     @OA\Property(
 *         property="languages",
 *         type="array",
 *         nullable=true,
 *         @OA\Items(type="integer"),
 *         description="Array of language IDs"
 *     ),
 *     @OA\Property(
 *         property="listing_id",
 *         type="integer",
 *         nullable=true,
 *         description="Listing ID"
 *     )
 * )
 */
class Leads
{




    /**
     * @OA\Get(
     *     path="/external/leads",
     *     summary="Get leads list",
     *     description="Get paginated list of leads with optional filters and search",
     *     operationId="getLeadsList",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="entity",
     *         in="query",
     *         description="Entity slug",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="with",
     *         in="query",
     *         description="Relations to include",
     *         required=false,
     *         @OA\Schema(type="array", @OA\Items(type="string"))
     *     ),
     *     @OA\Parameter(
     *         name="searchTerm",
     *         in="query",
     *         description="Search term for filtering",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="itemsPerPage",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *              type="object",
     *               @OA\Property(property="status", type="number", example=200),
     *               @OA\Property(property="title", type="string", example="Success!"),
     *               @OA\Property(property="message", type="string", example="Leads retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/LeadListResource")),
     *           @OA\Property(property="page", type="number", example=1),
     *           @OA\Property(property="itemsPerPage", type="number", example=10),
     *           @OA\Property(property="totalRecords", type="number", example=1),
     *         )
     *     )
     * )
     */
    public function index() {}
    /**
     * @OA\Post(
     *     path="/external/leads",
     *     summary="Create a new lead",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"first_name", "entity", "user_id"},
     *             @OA\Property(property="entity", type="string"),
     *             @OA\Property(property="first_name", type="string", maxLength=100),
     *             @OA\Property(property="last_name", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="name", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="email", type="string", format="email", maxLength=100, nullable=true),
     *             @OA\Property(property="mobile", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="phone", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="whatsapp", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="additional_mobile", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="additional_email", type="string", format="email", maxLength=100, nullable=true),
     *             @OA\Property(property="company", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="date_of_birth", type="string", format="date", nullable=true),
     *             @OA\Property(property="passport_number", type="string", maxLength=100, nullable=true),
     *             @OA\Property(property="passport_expiry", type="string", format="date", nullable=true),
     *             @OA\Property(property="gender", type="string", enum={"Male", "Female", "Other"}, nullable=true),
     *             @OA\Property(property="minimum_budget", type="integer", nullable=true),
     *             @OA\Property(property="maximum_budget", type="integer", nullable=true),
     *             @OA\Property(property="country_id", type="integer", nullable=true),
     *             @OA\Property(property="state_id", type="integer", nullable=true),
     *             @OA\Property(property="city_id", type="integer", nullable=true),
     *             @OA\Property(property="source_id", type="integer", nullable=true),
     *             @OA\Property(property="status_id", type="integer", nullable=true),
     *             @OA\Property(property="medium_id", type="integer", nullable=true),
     *
     *             @OA\Property(property="nationality_id", type="integer", nullable=true),
     *             @OA\Property(property="offering_type_id", type="integer", nullable=true),
     *             @OA\Property(property="lead_type", type="string", enum={"General", "Listing", "Campaign"}, nullable=true),
     *             @OA\Property(property="contact_method", type="string", enum={"Call", "Email", "WhatsApp"}, nullable=true),
     *             @OA\Property(property="finance", type="string", enum={"Cash", "Mortgage", "Mortgage Approved"}, nullable=true),
     *             @OA\Property(property="divisions", type="string", enum={"off_plan", "secondary_sale", "rental", "holiday_home"}, nullable=true),
     *             @OA\Property(property="is_archived", type="boolean", nullable=true),
     *             @OA\Property(property="meta", type="object", nullable=true),
     *             @OA\Property(property="score_meta", type="object", nullable=true),
     *             @OA\Property(property="active", type="boolean", nullable=true),
     *             @OA\Property(property="user_id", type="integer"),
     *             @OA\Property(property="note", type="string", nullable=true),
     *             @OA\Property(property="listing_id", type="integer", nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Lead created successfully",
     *         @OA\JsonContent(
     *             type="object",
     *              @OA\Property(property="status", type="number", example=201),
     *              @OA\Property(property="title", type="string", example="Success!"),
     *             @OA\Property(property="message", type="string", example="Lead created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Lead")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             type="object",
     *              @OA\Property(property="status", type="number", example=422),
     *             @OA\Property(property="title", type="string", example="Validation Error"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function store() {}
    /**
     * @OA\Get(
     *     path="/external/leads/{uuid}",
     *     summary="Get lead details",
     *     description="Get detailed information about a specific lead",
     *     operationId="getLeadDetails",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         description="Lead UUID",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="entity",
     *         in="query",
     *         description="Entity slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *       @OA\JsonContent(
     *              type="object",
     *               @OA\Property(property="status", type="number", example=201),
     *               @OA\Property(property="title", type="string", example="Success!"),
     *              @OA\Property(property="message", type="string", example="Lead Retrieved Successfully"),
     *              @OA\Property(property="data", ref="#/components/schemas/Lead")
     *          )
     *     )
     * )
     */
    public function show() {}
    /**
     * @OA\Put(
     *     path="/external/leads/{uuid}",
     *     summary="Update lead",
     *     description="Update an existing lead",
     *     operationId="updateLead",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         description="Lead UUID",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/UpdateLeadRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lead updated successfully",
     *       @OA\JsonContent(
     *               type="object",
     *                @OA\Property(property="status", type="number", example=201),
     *                @OA\Property(property="title", type="string", example="Success!"),
     *               @OA\Property(property="message", type="string", example="Lead Updated Successfully"),
     *               @OA\Property(property="data", ref="#/components/schemas/Lead")
     *           )
     *     )
     * )
     */
    public function update() {}

    /**
     * @OA\Delete(
     *     path="/external/leads/{uuid}",
     *     summary="Delete lead",
     *     description="Delete an existing lead",
     *     operationId="deleteLead",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         description="Lead UUID",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="entity",
     *         in="query",
     *         description="Entity slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *
     * @OA\Response(
     *          response=200,
     *          description="Lead deleted successfully",
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="number", example=200),
     *              @OA\Property(property="title",type="string", example="Success!"),
     *              @OA\Property(property="message", type="string", example="Lead deleted successfully"),
     *
     *          )
     *      ),
     * )
     */
    public function destroy() {}
    /**
     * @OA\Get(
     *     path="/external/leads/{uuid}/notes",
     *     summary="Get lead notes",
     *     description="Get notes associated with a lead",
     *     operationId="getLeadNotes",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         description="Lead UUID",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="entity",
     *         in="query",
     *         description="Entity slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     */

    /**
     * @OA\Post(
     *     path="/api/external/leads/preferences",
     *     summary="Create lead preference",
     *     description="Create a new preference for a lead",
     *     operationId="createLeadPreference",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StoreLeadPreferenceRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lead preference created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/LeadPreferenceResource")
     *     )
     * )
     */

    /**
     * @OA\Get(
     *     path="/api/external/leads/{uuid}/preferences",
     *     summary="Get lead preferences",
     *     description="Get preferences associated with a lead",
     *     operationId="getLeadPreferences",
     *     tags={"Leads"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         description="Lead UUID",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="entity",
     *         in="query",
     *         description="Entity slug",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/LeadPreferenceResource"))
     *         )
     *     )
     * )
     */


}
