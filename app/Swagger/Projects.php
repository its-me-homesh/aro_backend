<?php

namespace App\Swagger;

/**
 * @OA\PathItem(path="/external/projects")
 *
 * @OA\Schema(
 *     schema="ProjectList",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(
 *         property="developer",
 *         ref="#/components/schemas/DeveloperMini",
 *         nullable=true
 *     ),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="project_number", type="string", nullable=true),
 *     @OA\Property(property="unit_no_prefix", type="string", nullable=true),
 *     @OA\Property(property="source", type="string", nullable=true),
 *     @OA\Property(property="permit_number", type="string", nullable=true),
 *     @OA\Property(property="permit_issue_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="permit_expiry_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="permit_qr_image", type="string", nullable=true),
 *     @OA\Property(property="permit_validity", type="boolean"),
 *     @OA\Property(property="full_name", type="string", nullable=true),
 *     @OA\Property(property="website_url", type="string", nullable=true),
 *     @OA\Property(property="slug", type="string"),
 *     @OA\Property(property="title", type="string", nullable=true),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="color_code", type="string", nullable=true),
 *     @OA\Property(property="icon", type="string", nullable=true),
 *     @OA\Property(property="badge", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="display_order", type="integer", nullable=true),
 *     @OA\Property(
 *         property="meta",
 *         type="object",
 *         nullable=true
 *     ),
 *     @OA\Property(property="completion_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="location_id", type="integer", nullable=true),
 *     @OA\Property(property="starting_price", type="number", format="float", nullable=true),
 *     @OA\Property(property="status", type="string", nullable=true),
 *     @OA\Property(property="virtual_tour_url", type="string", nullable=true),
 *     @OA\Property(property="youtube_video_url", type="string", nullable=true),
 *     @OA\Property(property="launch_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="post_handover", type="string", nullable=true),
 *     @OA\Property(property="is_exclusive", type="boolean"),
 *     @OA\Property(property="during_construction_terms", type="string", nullable=true),
 *     @OA\Property(property="active", type="boolean"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Projects
{
    /**
     * @OA\Get(
     *      path="/external/projects",
     *      summary="Get paginated list of projects",
     *      tags={"Projects"},
     *      security={{"bearerAuth":{}}},
     *      @OA\Parameter(
     *          name="page",
     *          in="query",
     *          description="Page number",
     *          required=false,
     *          @OA\Schema(type="integer", default=1)
     *      ),
     *      @OA\Parameter(
     *          name="itemsPerPage",
     *          in="query",
     *          description="Items per page",
     *          required=false,
     *          @OA\Schema(type="integer", default=10)
     *      ),
     *      @OA\Parameter(
     *          name="with",
     *          in="query",
     *          description="Relations to include",
     *          required=false,
     *          @OA\Schema(type="array", @OA\Items(type="string"))
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="number", example=200),
     *              @OA\Property(property="title", type="string", example="Success!"),
     *              @OA\Property(property="message", type="string", example="Projects retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(ref="#/components/schemas/ProjectList")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="number", example="401"),
     *              @OA\Property(property="title", type="string", example="Unauthorized"),
     *              @OA\Property(property="message", type="string", example="Unauthenticated")
     *          )
     *      )
     *  )
     */
    public function index() {}
    /*
     * "location_id": 223,
    "delivery_date": "2029-05-30",
    "completion_date": "2029-02-28",
    "launch_date": "2029-03-30",
    "sale_start_date": "2029-01-01",
    "number_of_buildings": 2,
    "government_fee_per": 3,
    "categories": [
        1,
        2
    ],
    "amenities": [
        1,
        3,
        4
    ],
    "permit_number" : "1234",
    "permit_issue_date" : "2024-02-01",
    "permit_expiry_date" : "2024-02-02",
    "permit_qr_image": "trd",
    "permit_validity": 1,
    "status_id": 11,
    "announcement_date" : "2024-02-02",
    "booking_start_date" : "2024-02-02",
    "construction_start_date" : "2024-02-02",
    "expected_completion_date" : "2024-02-02"
     */

    /**
     * @OA\Post(
     *     path="/external/projects",
     *     summary="Create a new project",
     *     tags={"Projects"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"name", "developer_uuid"},
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="developer_uuid", type="string", format="uuid"),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="short_description", type="string"),
     *             @OA\Property(property="starting_price", type="string"),
     *             @OA\Property(property="location_id", type="integer"),
     *             @OA\Property(property="delivery_date", type="date"),
     *             @OA\Property(property="completion_date", type="date"),
     *             @OA\Property(property="launch_date", type="date"),
     *             @OA\Property(property="sale_start_date", type="date"),
     *             @OA\Property(property="number_of_buildings", type="number"),
     *             @OA\Property(property="government_fee_per", type="number"),
     *
     *             @OA\Property(property="permit_number", type="string"),
     *             @OA\Property(property="amenities", type="array", @OA\Items(type="integer")),
     *             @OA\Property(property="categories", type="array", @OA\Items(type="integer")),
     *             @OA\Property(property="permit_issue_date", type="date"),
     *             @OA\Property(property="permit_expiry_date", type="date"),
     *             @OA\Property(property="permit_qr_image", type="string"),
     *             @OA\Property(property="permit_validity", type="number", example=1),
     *             @OA\Property(property="status_id", type="number", example=11),
     *             @OA\Property(property="announcement_date", type="date"),
     *             @OA\Property(property="booking_start_date", type="date"),
     *             @OA\Property(property="construction_start_date", type="date"),
     *             @OA\Property(property="expected_completion_date", type="date"),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Project created successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/Project")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function store() {}

    /**
     * @OA\Get(
     *     path="/external/projects/{uuid}",
     *     summary="Get project by UUID",
     *     tags={"Projects"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="with",
     *         in="query",
     *         description="Relations to include",
     *         required=false,
     *         @OA\Schema(type="array", @OA\Items(type="string"))
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project details",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/Project")
     *         )
     *     )
     * )
     */
    public function show() {}

    /**
     * @OA\Put(
     *     path="/external/projects/{uuid}",
     *     summary="Update an existing project",
     *     tags={"Projects"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         description="UUID of the project",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"uuid", "name"},
     *             @OA\Property(property="uuid", type="string", format="uuid"),
     *             @OA\Property(property="developer_uuid", type="string", format="uuid"),
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="permit_issue_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="permit_expiry_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="permit_number", type="string", nullable=true),
     *             @OA\Property(property="permit_qr_image", type="string", nullable=true),
     *             @OA\Property(property="permit_validity", type="boolean", nullable=true),
     *             @OA\Property(property="website_url", type="string", nullable=true),
     *             @OA\Property(property="slug", type="string", nullable=true),
     *             @OA\Property(property="description", type="string", nullable=true),
     *             @OA\Property(property="short_description", type="string", nullable=true),
     *             @OA\Property(property="delivery_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="sale_start_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="number_of_buildings", type="integer", nullable=true),
     *             @OA\Property(property="government_fee_per", type="number", format="float", nullable=true),
     *             @OA\Property(property="image_path", type="string", nullable=true),
     *             @OA\Property(property="banner_image_path", type="string", nullable=true),
     *             @OA\Property(property="display_order", type="integer", nullable=true),
     *             @OA\Property(property="meta", type="object", nullable=true),
     *             @OA\Property(property="completion_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="latitude", type="number", format="float", nullable=true),
     *             @OA\Property(property="longitude", type="number", format="float", nullable=true),
     *             @OA\Property(property="master_plan", type="string", nullable=true),
     *             @OA\Property(property="location_id", type="integer", nullable=true),
     *             @OA\Property(property="starting_price", type="string", nullable=true),
     *             @OA\Property(property="status", type="string", nullable=true),
     *             @OA\Property(property="virtual_tour_url", type="string", nullable=true),
     *             @OA\Property(property="launch_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="during_construction_terms", type="string", nullable=true),
     *             @OA\Property(property="status_id", type="integer", nullable=true),
     *             @OA\Property(property="announcement_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="booking_start_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="construction_start_date", type="string", format="date", nullable=true),
     *             @OA\Property(property="expected_completion_date", type="string", format="date", nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project updated successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Project updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/ProjectList")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Project not found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Project not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="number", example=422),
     *             @OA\Property(property="title", type="string", example="Validation Error"),
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function update() {}

    /**
     * @OA\Delete(
     *     path="/external/projects/{uuid}",
     *     summary="Delete project",
     *     tags={"Projects"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project deleted successfully",
     *         @OA\JsonContent(
     *             type="object",
     *            @OA\Property(property="status", type="number", example=200),
     *              @OA\Property(property="title", type="string", example="Success"),
     *              @OA\Property(property="message", type="string", example="Project deleted successfully"),
     *         )
     *     )
     * )
     */
    public function destroy() {}
}
