<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\PathItem(path="/entities")
 * @OA\Tag(
 * name="Entity",
 * description="API Endpoints for Entity/Company Management"
 * )
 *
 * @OA\Schema(
 *     schema="EntityMini",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="legal_name", type="string", nullable=true),
 *     @OA\Property(property="slug", type="string"),
 *     @OA\Property(property="active", type="boolean")
 * )
 *
 * @OA\Schema(
 *     schema="Entity",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="legal_name", type="string", nullable=true),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="status", type="string", enum={"Active", "Pending Approval", "Inactive"}),
 *     @OA\Property(property="slug", type="string"),
 *     @OA\Property(property="licences_number", type="string", nullable=true),
 *     @OA\Property(property="email", type="string", format="email", nullable=true),
 *     @OA\Property(property="phone_number", type="string", nullable=true),
 *     @OA\Property(property="office_address", type="string", nullable=true),
 *     @OA\Property(property="start_date", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="end_date", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="website_link", type="string", nullable=true),
 *     @OA\Property(property="logo_path", type="object", nullable=true),
 *     @OA\Property(property="banner_path", type="object", nullable=true),
 *     @OA\Property(property="display_order", type="integer", nullable=true),
 *     @OA\Property(property="meta", type="object", nullable=true),
 *     @OA\Property(property="parent_id", type="integer", nullable=true),
 *     @OA\Property(property="head_user_id", type="integer", nullable=true),
 *     @OA\Property(property="active", type="boolean"),
 *     @OA\Property(property="country", ref="#/components/schemas/CountryMini", nullable=true),
 *     @OA\Property(property="state", ref="#/components/schemas/StateMini", nullable=true),
 *     @OA\Property(property="city", ref="#/components/schemas/CityMini", nullable=true),
 *     @OA\Property(property="parent", ref="#/components/schemas/EntityMini", nullable=true),
 *     @OA\Property(property="head_user", ref="#/components/schemas/UserMini", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true)
 * )
 */

class Entities
{
    /**
     * @OA\Get(
     *     path="/external/entities",
     *     summary="Get all entities",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="itemsPerPage",
     *         in="query",
     *         description="Items per page",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="searchTerm",
     *         in="query",
     *         description="Search term",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *              @OA\Property(property="status", type="number", example=200),
     *                @OA\Property(property="title", type="string", example="Success!"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EntityMini")),
     *              @OA\Property(property="message", type="string", example="Entities retrieved successfully"),
     *          @OA\Property(property="page", type="number", example=1),
     *            @OA\Property(property="itemsPerPage", type="number", example=10),
     *            @OA\Property(property="totalRecords", type="number", example=1),
     *         )
     *     )
     * )
     */
    public function index() {}

    /**
     * @OA\Post(
     *     path="/external/entities",
     *     summary="Create new entity",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="legal_name", type="string"),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="status", type="string", enum={"Active", "Pending Approval", "Inactive"}),
     *             @OA\Property(property="licences_number", type="string"),
     *             @OA\Property(property="country_id", type="number"),
     *             @OA\Property(property="state_id", type="integer"),
     *             @OA\Property(property="city_id", type="integer"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="phone_number", type="string"),
     *             @OA\Property(property="office_address", type="string"),
     *             @OA\Property(property="start_date", type="string", format="date-time"),
     *             @OA\Property(property="end_date", type="string", format="date-time"),
     *             @OA\Property(property="website_link", type="string"),
     *             @OA\Property(property="logo_path", type="object"),
     *             @OA\Property(property="banner_path", type="object"),
     *             @OA\Property(property="display_order", type="integer"),
     *             @OA\Property(property="meta", type="object"),
     *             @OA\Property(property="parent_id", type="string", format="uuid"),
     *             @OA\Property(property="head_user_id", type="string", format="uuid"),
     *             @OA\Property(property="active", type="boolean")
     *         )
     *     ),
     *  @OA\Response(
     * *           response=200,
     * *           description="Success",
     * *           @OA\JsonContent(
     * *                @OA\Property(property="status", type="number", example=200),
     * *                  @OA\Property(property="title", type="string", example="Success!"),
     * *              @OA\Property(property="message", type="string", example="Entity created successfully"),
     * *               @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Entity"))
     * *
     * *
     * *           )
     * *       )
     * )
     */
    public function store() {}

    /**
     * @OA\Get(
     *     path="/external/entities/{uuid}",
     *     summary="Get entity details",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *  @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *               @OA\Property(property="status", type="number", example=200),
     *                 @OA\Property(property="title", type="string", example="Success!"),
     *     @OA\Property(property="message", type="string", example="Entity fetched successfully"),
     *              @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Entity"))
     *
     *
     *          )
     *      )
     * )
     */
    public function show() {}

    /**
     * @OA\Put(
     *     path="/external/entities/{uuid}",
     *     summary="Update entity",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Entity")
     *     ),
     *
     *  @OA\Response(
     *           response=200,
     *           description="Success",
     *           @OA\JsonContent(
     *                @OA\Property(property="status", type="number", example=200),
     *                  @OA\Property(property="title", type="string", example="Success!"),
     *              @OA\Property(property="message", type="string", example="Entity updated successfully"),
     *               @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Entity"))
     *
     *
     *           )
     *       )
     * )
     */
    public function update() {}

    /**
     * @OA\Delete(
     *     path="/external/entities/{uuid}",
     *     summary="Delete entity",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="integer", example=200),
     *             @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="Entity deleted successfully")
     *         )
     *     )
     * )
     */
    public function destroy() {}

    /**
     * @OA\Get(
     *     path="/external/entities/{uuid}/users",
     *     summary="Get entity users",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="itemsPerPage",
     *         in="query",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/UserMini")),
     *             @OA\Property(property="meta", ref="#/components/schemas/PaginationMeta")
     *         )
     *     )
     * )
     */
    public function getEntityUsers() {}
}
