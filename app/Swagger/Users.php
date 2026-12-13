<?php

namespace App\Swagger;

/**
 * @OA\PathItem(path="/users")
 *
 * @OA\Schema(
 *     schema="UserList",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="first_name", type="string"),
 *     @OA\Property(property="last_name", type="string"),
 *     @OA\Property(property="email", type="string", format="email"),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true),
 *     @OA\Property(property="mobile", type="string", nullable=true),
 *     @OA\Property(property="additional_mobile", type="string", nullable=true),
 *     @OA\Property(property="whatsapp", type="string", nullable=true),
 *     @OA\Property(property="date_of_birth", type="string", format="date", nullable=true),
 *     @OA\Property(property="passport", type="string", nullable=true),
 *     @OA\Property(property="passport_expiry", type="string", format="date", nullable=true),
 *     @OA\Property(property="is_archived", type="boolean"),
 *     @OA\Property(property="nationality_id", type="integer", nullable=true),
 *     @OA\Property(property="user_type", type="string"),
 *     @OA\Property(property="gender", type="string", nullable=true),
 *     @OA\Property(property="meta", type="object", nullable=true),
 *     @OA\Property(property="active", type="boolean"),
 *     @OA\Property(property="documents", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="entities", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="parent_id", type="integer", nullable=true),
 *     @OA\Property(property="languages", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="role", type="object", nullable=true),
 *     @OA\Property(property="roles", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="UserDetails",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="first_name", type="string"),
 *     @OA\Property(property="last_name", type="string"),
 *     @OA\Property(property="email", type="string", format="email"),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true),
 *     @OA\Property(property="mobile", type="string", nullable=true),
 *     @OA\Property(property="additional_mobile", type="string", nullable=true),
 *     @OA\Property(property="whatsapp", type="string", nullable=true),
 *     @OA\Property(property="date_of_birth", type="string", format="date", nullable=true),
 *     @OA\Property(property="passport", type="string", nullable=true),
 *     @OA\Property(property="passport_expiry", type="string", format="date", nullable=true),
 *     @OA\Property(property="is_archived", type="boolean"),
 *     @OA\Property(property="nationality_id", type="integer", nullable=true),
 *     @OA\Property(property="user_type", type="string"),
 *     @OA\Property(property="gender", type="string", nullable=true),
 *     @OA\Property(property="meta", type="object", nullable=true),
 *     @OA\Property(property="active", type="boolean"),
 *     @OA\Property(
 *         property="entities",
 *         type="array",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer"),
 *             @OA\Property(property="uuid", type="string", format="uuid"),
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="legal_name", type="string"),
 *             @OA\Property(property="slug", type="string"),
 *             @OA\Property(property="logo_path", type="string", nullable=true)
 *         )
 *     ),
 *     @OA\Property(property="parent_id", type="integer", nullable=true),
 *     @OA\Property(
 *         property="languages",
 *         type="array",
 *         @OA\Items(type="object")
 *     ),
 *     @OA\Property(property="role", type="string"),
 *     @OA\Property(
 *         property="roles",
 *         type="array",
 *         @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="integer"),
 *             @OA\Property(property="uuid", type="string", format="uuid"),
 *             @OA\Property(property="name", type="string")
 *         )
 *     ),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Users
{
    /**
     *
     * @OA\Get(
     *      path="/external/users",
     *      summary="Get paginated list of users",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      @OA\Parameter(
     *          name="page",
     *          in="query",
     *          description="Page number",
     *          required=false,
     *          @OA\Schema(type="integer", default=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="number", example="200"),
     *              @OA\Property(property="message", type="string", example="Users retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(ref="#/components/schemas/UserList")
     *              ),
     *     @OA\Property(property="page", type="number", example=1),
     *     @OA\Property(property="itemsPerPage", type="string", example=1),
     *     @OA\Property(property="totalRecords", type="number", example=1),
     *          )
     *      ),
     *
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


    /**
     * @OA\Post(
     *     path="/external/users",
     *     summary="Create a new user",
     *     tags={"Users"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"name", "email", "password","first_name","last_name"},
     *             @OA\Property(property="first_name", type="string"),
     *             @OA\Property(property="last_name", type="string"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="mobile", type="string"),
     *             @OA\Property(property="password", type="string", format="password"),
     *            @OA\Property(property="entities", type="array",  @OA\Items(type="integer")),
     *            @OA\Property(property="roles", type="array",  @OA\Items(type="integer")),
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User created successfully",
     *         @OA\JsonContent(
     *             type="object",
     *            @OA\Property(property="status", type="number", example=200),
     *               @OA\Property(property="title", type="string", example="Success"),
     *               @OA\Property(property="message", type="string", example="User created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/UserDetails")
     *         )
     *     )
     * )
     */
    public function store() {}

    /**
     * @OA\Get(
     *     path="/external/users/{uuid}",
     *     summary="Get user by UUID",
     *     tags={"Users"},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User details",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean"),
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     )
     * )
     */
    public function show() {}

    /**
     * @OA\Put(
     *     path="/external/users/{uuid}",
     *     summary="Update user details",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         description="UUID of the user",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"first_name", "last_name", "email"},
     *             @OA\Property(property="uuid", type="string", format="uuid"),
     *             @OA\Property(property="first_name", type="string"),
     *             @OA\Property(property="last_name", type="string"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="mobile", type="string", nullable=true),
     *             @OA\Property(
     *                 property="entities",
     *                 type="array",
     *                 @OA\Items(type="integer")
     *             ),
     *             @OA\Property(
     *                 property="roles",
     *                 type="array",
     *                 @OA\Items(type="integer")
     *             ),
     *             @OA\Property(
     *                 property="languages",
     *                 type="array",
     *                 @OA\Items(type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User updated successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="integer", example=200),
     *             @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="User updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/UserDetails")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="integer", example=404),
     *             @OA\Property(property="title", type="string", example="Not Found"),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="integer", example=422),
     *             @OA\Property(property="title", type="string", example="Validation Error"),
     *             @OA\Property(property="message", type="string", example="The given data was invalid"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function update() {}

    /**
     * @OA\Delete(
     *     path="/external/users/{uuid}",
     *     summary="Delete user",
     *     tags={"Users"},
     *     @OA\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User deleted successfully",
     *         @OA\JsonContent(
     *             type="object",
     *              @OA\Property(property="success", type="boolean"),
     *              @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string")
     *         )
     *     )
     * )
     */
    public function destroy() {}

}
