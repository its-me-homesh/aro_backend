<?php
// app/Swagger/OpenListings.php

namespace App\Swagger;

/**
 * @OA\PathItem(path="/open/listings")
 */
class OpenListings
{
    /**
     * @OA\Get(
     *     path="/open/listings",
     *     summary="Get paginated list of public listings",
     *     tags={"Open Listings"},
     *     @OA\Parameter(
     *          name="entity",
     *          in="query",
     *          description="Entity Name Slug",
     *          required=true,
     *          @OA\Schema(type="string", default=1),
     *     @OA\Examples(
     *        example="entity",
     *     value="main-entity",
     *     summary="Main entity ",
     *     description="Main entity"
     *     ),
     *      ),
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
     *         name="sortBy",
     *         in="query",
     *         description="Column to sort by",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *             enum={"id", "created_at", "updated_at", "price", "built_size", "plot_size"},
     *             default="id"
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="orderBy",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, default="desc")
     *     ),
     *     @OA\Parameter(
     *         name="with",
     *         in="query",
     *         description="Relations to include",
     *         required=false,
     *         @OA\Schema(
     *             type="array",
     *             @OA\Items(
     *                 type="string",
     *                 enum={"views", "amenities", "location", "developer", "project", "category", "user"}
     *             )
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="purpose",
     *         in="query",
     *         description="Listing purpose",
     *         required=false,
     *         @OA\Schema(type="string", enum={"Rent", "Sale"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=200),
     *             @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="Listings retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="uuid", type="string", format="uuid"),
     *                     @OA\Property(property="ref_number", type="string"),
     *                     @OA\Property(property="title", type="string"),
     *                     @OA\Property(property="title_ar", type="string"),
     *                     @OA\Property(property="description", type="string"),
     *                     @OA\Property(property="description_ar", type="string"),
     *                     @OA\Property(property="purpose", type="string", enum={"Sale","Rent"}),
     *                     @OA\Property(property="title_deed_number", type="string", enum={"Rent", "Sale"}),
     *                     @OA\Property(property="plot_size", type="number"),
     *                     @OA\Property(property="built_size", type="number"),
     *                     @OA\Property(property="size_unit", type="string"),
     *                     @OA\Property(property="price", type="number"),
     *                     @OA\Property(property="price_frequency", type="string", enum={"Yearly", "Monthly", "Weekly", "Daily"}),
     *                     @OA\Property(property="hide_price", type="boolean"),
     *                     @OA\Property(property="changes_pending", type="boolean"),
     *                     @OA\Property(property="service_charges", type="number"),
     *                     @OA\Property(property="payment_method", type="string", enum={"Cash", "Installments", "Cash, Installments"}),
     *                     @OA\Property(property="down_payment_price", type="string"),
     *                     @OA\Property(property="cheques", type="string"),
     *                     @OA\Property(property="completion_status", type="string",enum={"Ready Primary", "Ready Secondary", "Off-Plan Primary", "Off-Plan Secondary"}),
     *                     @OA\Property(property="built_year", type="string"),
     *                     @OA\Property(property="floor_number", type="string"),
     *                     @OA\Property(property="building_stories", type="string"),
     *                     @OA\Property(property="parkings", type="string"),
     *                     @OA\Property(property="furnished", type="string", enum={"Furnished", "Semi-Furnished", "Unfurnished"}),
     *                     @OA\Property(property="status", type="string", enum={"Archived", "Refused", "Draft", "Pending", "Published", "Unpublished", "Unpublished Pending"}),
     *                     @OA\Property(property="state", type="string", enum={"Live", "Pocket", "Developer"}),
     *                     @OA\Property(property="view_360_url", type="string"),
     *                     @OA\Property(property="villa_type", type="boolean"),
     *                     @OA\Property(property="video_url", type="boolean"),
     *                     @OA\Property(property="short_link", type="boolean"),
     *                     @OA\Property(property="availability_date", type="string"),
     *                     @OA\Property(property="permit_number", type="string"),
     *                     @OA\Property(property="permit_qr_image", type="string"),
     *                     @OA\Property(property="permit_validity", type="boolean"),
     *                     @OA\Property(property="permit_issue_date", type="string", format="date"),
     *                     @OA\Property(property="permit_expiry_date", type="string", format="date"),
     *                     @OA\Property(property="meta_title", type="string"),
     *                     @OA\Property(property="meta_description", type="string"),
     *                     @OA\Property(property="is_featured", type="boolean"),
     *                     @OA\Property(property="is_exclusive", type="boolean"),
     *                     @OA\Property(property="exclusive_start_date", type="string", format="date"),
     *                     @OA\Property(property="exclusive_end_date", type="string", format="date"),
     *                     @OA\Property(property="contract_start_date", type="string", format="date"),
     *                     @OA\Property(property="contract_end_date", type="string", format="date"),
     *                     @OA\Property(property="meta", type="object"),
     *                     @OA\Property(property="score_meta", type="object"),
     *                     @OA\Property(property="created_at", type="string", format="date-time"),
     *                     @OA\Property(property="updated_at", type="string", format="date-time"),
     *                     @OA\Property(property="archived_at", type="string", format="date-time"),
     *                     @OA\Property(property="published_at", type="string", format="date-time"),
     *                     @OA\Property(property="unpublished_at", type="string", format="date-time"),
     *                     @OA\Property(property="deleted_at", type="string", format="date-time"),
     *                     @OA\Property(property="featured_thumbnail_image", type="string"),
     *                     @OA\Property(property="built_size_sqm", type="number"),
     *     @OA\Property(
     *           property="bed",
     *           type="string"
     *       ),
     *       @OA\Property(
     *           property="bath",
     *           type="string"
     *       ),
     *                   @OA\Property(
     *                         property="views",
     *                         type="array",
     *                         @OA\Items(ref="#/components/schemas/ViewOpen")
     *                     ),
     *                     @OA\Property(
     *                         property="amenities",
     *                         type="array",
     *                         @OA\Items(ref="#/components/schemas/AmenityOpen")
     *                     ),
     *                     @OA\Property(property="location", ref="#/components/schemas/LocationOpen"),
     *                     @OA\Property(property="developer", ref="#/components/schemas/DeveloperOpen"),
     *                     @OA\Property(property="project", ref="#/components/schemas/ProjectOpen"),
     *                     @OA\Property(property="category", ref="#/components/schemas/CategoryOpen")
     *                 )
     *             ),
     *     @OA\Property(
     *            property="portals",
     *            type="array",
     *       @OA\Items(
     *           type="object",
     *       @OA\Property(property="name", type="string"),
     *      @OA\Property(property="slug", type="string"),
     *      @OA\Property(property="thumbnail_image_path", type="string")
     *           )
     *      ),
     *             @OA\Property(property="page", type="integer", example=1),
     *             @OA\Property(property="itemsPerPage", type="integer", example=10),
     *             @OA\Property(property="totalRecords", type="integer", example=50)
     *         )
     *     )
     * )
     */
    public function index()
    {
    }

    /**
     * @OA\Get(
     *     path="/open/listings/{ref_number}",
     *     summary="Get listing details by ref_number",
     *     tags={"Open Listings"},
     *     @OA\Parameter(
     *         name="ref_number",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *           name="entity",
     *           in="query",
     *           description="Entity Name Slug",
     *           required=true,
     *           @OA\Schema(type="string", default=1),
     *      @OA\Examples(
     *         example="entity",
     *      value="main-entity",
     *      summary="Main entity ",
     *      description="Main entity"
     *      ),
     *       ),
     *     @OA\Parameter(
     *         name="with",
     *         in="query",
     *         description="Relations to include",
     *         required=false,
     *         @OA\Schema(
     *             type="array",
     *             @OA\Items(
     *                 type="string",
     *                 enum={"views", "amenities", "location", "developer", "project", "category", "user"}
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=200),
     *             @OA\Property(property="title", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="Listing retrieved successfully"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 ref="#/components/schemas/ListingOpen"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Listing not found"
     *     )
     * )
     */
    public function show()
    {
    }
}
