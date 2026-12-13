<?php

namespace App\Swagger;

/**
 * @OA\PathItem(path="/external/developers")
 * @OA\Schema(
 *      schema="StoreDeveloperRequest",
 *      required={"name"},
 *      @OA\Property(property="name", type="string", maxLength=255),
 *      @OA\Property(property="full_name", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="website_url", type="string", maxLength=100, nullable=true),
 *      @OA\Property(property="address", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="address_line_1", type="string", nullable=true),
 *      @OA\Property(property="address_line_2", type="string", nullable=true),
 *      @OA\Property(property="contact_no", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="contact_email", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="main_developer", type="string", maxLength=255, nullable=true),
 *      @OA\Property(
 *          property="status",
 *          type="string",
 *          enum={"Live", "Pending", "Inactive"},
 *          nullable=true
 *      ),
 *      @OA\Property(property="description", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *      @OA\Property(property="image_path", type="string", nullable=true),
 *      @OA\Property(property="banner_image_path", type="string", nullable=true),
 *      @OA\Property(property="display_order", type="integer", nullable=true),
 *      @OA\Property(property="meta", type="object", nullable=true, description="Meta data in JSON format"),
 *      @OA\Property(property="active", type="boolean", nullable=true),
 *      @OA\Property(property="po_box", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="state_id", type="integer", nullable=true),
 *      @OA\Property(property="country_id", type="integer", nullable=true),
 *      @OA\Property(property="trn_number", type="string", maxLength=255, nullable=true)
 *  )
 * @OA\Schema(
 *      schema="UpdateDeveloperRequest",
 *      required={"uuid", "name"},
 *      @OA\Property(property="uuid", type="string", format="uuid", description="Developer UUID"),
 *      @OA\Property(property="name", type="string", maxLength=255),
 *      @OA\Property(property="full_name", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="website_url", type="string", maxLength=100, nullable=true),
 *      @OA\Property(property="address", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="address_line_1", type="string", nullable=true),
 *      @OA\Property(property="address_line_2", type="string", nullable=true),
 *      @OA\Property(property="contact_no", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="contact_email", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="main_developer", type="string", maxLength=255, nullable=true),
 *      @OA\Property(
 *          property="status",
 *          type="string",
 *          enum={"Live", "Pending", "Inactive"},
 *          nullable=true
 *      ),
 *      @OA\Property(property="description", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *      @OA\Property(property="image_path", type="string", nullable=true),
 *      @OA\Property(property="banner_image_path", type="string", nullable=true),
 *      @OA\Property(property="display_order", type="integer", nullable=true),
 *      @OA\Property(property="meta", type="object", nullable=true),
 *      @OA\Property(property="active", type="boolean", nullable=true),
 *      @OA\Property(property="po_box", type="string", maxLength=255, nullable=true),
 *      @OA\Property(property="city_id", type="integer", nullable=true),
 *      @OA\Property(property="state_id", type="integer", nullable=true),
 *      @OA\Property(property="country_id", type="integer", nullable=true),
 *      @OA\Property(property="trn_number", type="string", maxLength=255, nullable=true),
 *      @OA\Property(
 *          property="file",
 *          type="string",
 *          format="binary",
 *          description="Supported formats: jpeg, png, jpg, gif, svg, pdf, xls, xlsx, docx, webp",
 *          nullable=true
 *      )
 *  )
 *
 *
 * @OA\Schema(
 *      schema="DeveloperExternal",
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string"),
 *      @OA\Property(property="source", type="string", nullable=true),
 *      @OA\Property(property="slug", type="string"),
 *      @OA\Property(property="full_name", type="string", nullable=true),
 *      @OA\Property(property="website_url", type="string", nullable=true),
 *      @OA\Property(property="address", type="string", nullable=true),
 *      @OA\Property(property="address_line_2", type="string", nullable=true),
 *      @OA\Property(property="contact_no", type="string", nullable=true),
 *      @OA\Property(property="contact_email", type="string", nullable=true),
 *      @OA\Property(property="main_developer", type="boolean"),
 *      @OA\Property(property="status", type="string"),
 *      @OA\Property(property="description", type="string", nullable=true),
 *      @OA\Property(property="display_order", type="integer", nullable=true),
 *      @OA\Property(property="active", type="boolean"),
 *      @OA\Property(property="po_box", type="string", nullable=true),
 *
 *      @OA\Property(
 *          property="state",
 *          ref="#/components/schemas/StateMini"
 *      ),
 *      @OA\Property(
 *          property="country",
 *          ref="#/components/schemas/CountryMini"
 *      ),
 *       @OA\Property(property="trn_number", type="string", nullable=true),
 *       @OA\Property(property="created_at", type="string", format="date-time"),
 *       @OA\Property(property="updated_at", type="string", format="date-time")
 *
 *  )
 */


class Developers
{
    /**
     * @OA\Get(
     *     path="/external/developers",
     *     summary="Get paginated list of developers",
     *     tags={"Developers"},
     *     security={{"bearerAuth":{}}},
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
     *     @OA\Parameter(
     *         name="searchTerm",
     *         in="query",
     *         description="Search term",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="sortBy",
     *         in="query",
     *         description="Sort by column",
     *         required=false,
     *         @OA\Schema(type="string", default="id")
     *     ),
     *     @OA\Parameter(
     *         name="orderBy",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, default="desc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/DeveloperExternal")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=403, description="Permission Denied")
     * )
     */
    public function index() {}

    /**
     * @OA\Post(
     *     path="/external/developers",
     *     summary="Create a new developer",
     *     tags={"Developers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StoreDeveloperRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Developer created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/DeveloperExternal")
     *         )
     *     )
     * )
     */
    public function store() {}

    /**
     * @OA\Get(
     *     path="/external/developers/{uuid}",
     *     summary="Get developer details",
     *     tags={"Developers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/DeveloperExternal")
     *         )
     *     )
     * )
     */
    public function show() {}

    /**
     * @OA\Put(
     *     path="/external/developers/{uuid}",
     *     summary="Update developer details",
     *     tags={"Developers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"uuid", "name"},
     *                 @OA\Property(property="uuid", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", maxLength=255),
     *                 @OA\Property(property="full_name", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="website_url", type="string", maxLength=100, nullable=true),
     *                 @OA\Property(property="address", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="address_line_1", type="string", nullable=true),
     *                 @OA\Property(property="address_line_2", type="string", nullable=true),
     *                 @OA\Property(property="contact_no", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="contact_email", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="main_developer", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(
     *                     property="status",
     *                     type="string",
     *                     enum={"Live", "Pending", "Inactive"},
     *                     nullable=true
     *                 ),
     *                 @OA\Property(property="description", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
     *                 @OA\Property(property="image_path", type="string", nullable=true),
     *                 @OA\Property(property="banner_image_path", type="string", nullable=true),
     *                 @OA\Property(property="display_order", type="integer", nullable=true),
     *                 @OA\Property(property="meta", type="string", nullable=true, description="Meta data as JSON string"),
     *                 @OA\Property(property="active", type="boolean", nullable=true),
     *                 @OA\Property(property="po_box", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(property="city_id", type="integer", nullable=true),
     *                 @OA\Property(property="state_id", type="integer", nullable=true),
     *                 @OA\Property(property="country_id", type="integer", nullable=true),
     *                 @OA\Property(property="trn_number", type="string", maxLength=255, nullable=true),
     *                 @OA\Property(
     *                     property="file",
     *                     type="string",
     *                     format="binary",
     *                     description="Supported formats: jpeg, png, jpg, gif, svg, pdf, xls, xlsx, docx, webp"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Developer updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/DeveloperExternal")
     *         )
     *     )
     * )
     */
    public function update() {}

    /**
     * @OA\Delete(
     *     path="/external/developers/{uuid}",
     *     summary="Delete a developer",
     *     tags={"Developers"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Developer deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="number", example=200),
     *             @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string",example="Developer deleted successfully")
     *         )
     *     )
     * )
     */
    public function destroy() {}
}

/**

 */
