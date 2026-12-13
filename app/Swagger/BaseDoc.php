<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\OpenApi(
 *     @OA\Info(
 *         title="ARO API",
 *         version="1.0.0",
 *         description="API Documentation",
 *         @OA\Contact(
 *             email="support@aro.ae"
 *         )
 *     ),
 *
 *     @OA\Server(
 *         url=L5_SWAGGER_CONST_HOST,
 *         description="API Server"
 *     ),
 *   @OA\Components(
 *          @OA\SecurityScheme(
 *              securityScheme="bearerAuth",
 *              type="http",
 *              scheme="bearer",
 *              bearerFormat="JWT"
 *          )
 *      )
 *
 *
 * )
 *
 * @OA\Schema(
 *       schema="PaginationMeta",
 *       @OA\Property(property="page", type="integer"),
 *       @OA\Property(property="itemsPerPage", type="integer"),
 *       @OA\Property(property="totalRecords", type="integer")
 *   )
 * @OA\Schema(
 *      schema="ListingOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *                      @OA\Property(property="ref_number", type="string"),
 *                      @OA\Property(property="title", type="string"),
 *                      @OA\Property(property="title_ar", type="string"),
 *                      @OA\Property(property="description", type="string"),
 *                      @OA\Property(property="description_ar", type="string"),
 *                      @OA\Property(property="purpose", type="string", enum={"Sale","Rent"}),
 *                      @OA\Property(property="title_deed_number", type="string", enum={"Rent", "Sale"}),
 *                      @OA\Property(property="plot_size", type="number"),
 *                      @OA\Property(property="built_size", type="number"),
 *                      @OA\Property(property="size_unit", type="string"),
 *                      @OA\Property(property="price", type="number"),
 *                      @OA\Property(property="price_frequency", type="string", enum={"Yearly", "Monthly", "Weekly", "Daily"}),
 *                      @OA\Property(property="hide_price", type="boolean"),
 *                      @OA\Property(property="changes_pending", type="boolean"),
 *                      @OA\Property(property="service_charges", type="number"),
 *                      @OA\Property(property="payment_method", type="string", enum={"Cash", "Installments", "Cash, Installments"}),
 *                      @OA\Property(property="down_payment_price", type="string"),
 *                      @OA\Property(property="cheques", type="string"),
 *                      @OA\Property(property="completion_status", type="string",enum={"Ready Primary", "Ready Secondary", "Off-Plan Primary", "Off-Plan Secondary"}),
 *                      @OA\Property(property="built_year", type="string"),
 *                      @OA\Property(property="floor_number", type="string"),
 *                      @OA\Property(property="building_stories", type="string"),
 *                      @OA\Property(property="parkings", type="string"),
 *                      @OA\Property(property="furnished", type="string", enum={"Furnished", "Semi-Furnished", "Unfurnished"}),
 *                      @OA\Property(property="status", type="string", enum={"Archived", "Refused", "Draft", "Pending", "Published", "Unpublished", "Unpublished Pending"}),
 *                      @OA\Property(property="state", type="string", enum={"Live", "Pocket", "Developer"}),
 *                      @OA\Property(property="view_360_url", type="string"),
 *                      @OA\Property(property="villa_type", type="boolean"),
 *                      @OA\Property(property="video_url", type="boolean"),
 *                      @OA\Property(property="short_link", type="boolean"),
 *                      @OA\Property(property="availability_date", type="string"),
 *                      @OA\Property(property="permit_number", type="string"),
 *                      @OA\Property(property="permit_qr_image", type="string"),
 *                      @OA\Property(property="permit_validity", type="boolean"),
 *                      @OA\Property(property="permit_issue_date", type="string", format="date"),
 *                      @OA\Property(property="permit_expiry_date", type="string", format="date"),
 *                      @OA\Property(property="meta_title", type="string"),
 *                      @OA\Property(property="meta_description", type="string"),
 *                      @OA\Property(property="is_featured", type="boolean"),
 *                      @OA\Property(property="is_exclusive", type="boolean"),
 *                      @OA\Property(property="exclusive_start_date", type="string", format="date"),
 *                      @OA\Property(property="exclusive_end_date", type="string", format="date"),
 *                      @OA\Property(property="contract_start_date", type="string", format="date"),
 *                      @OA\Property(property="contract_end_date", type="string", format="date"),
 *                      @OA\Property(property="meta", type="object"),
 *                      @OA\Property(property="score_meta", type="object"),
 *                      @OA\Property(property="created_at", type="string", format="date-time"),
 *                      @OA\Property(property="updated_at", type="string", format="date-time"),
 *                      @OA\Property(property="archived_at", type="string", format="date-time"),
 *                      @OA\Property(property="published_at", type="string", format="date-time"),
 *                      @OA\Property(property="unpublished_at", type="string", format="date-time"),
 *                      @OA\Property(property="deleted_at", type="string", format="date-time"),
 *                      @OA\Property(property="featured_thumbnail_image", type="string"),
 *                      @OA\Property(property="built_size_sqm", type="number"),
 *      @OA\Property(
 *          property="bed",
 *          type="string"
 *      ),
 *      @OA\Property(
 *          property="bath",
 *          type="string"
 *      ),
 *
 *     @OA\Property(
 *           property="views",
 *           type="array",
 *           @OA\Items(
 *               type="object",
 *               @OA\Property(property="uuid", type="string", format="uuid"),
 *               @OA\Property(property="name", type="string"),
 *               @OA\Property(property="description", type="string"),
 *               @OA\Property(property="banner_image_path", type="string"),
 *               @OA\Property(property="thumbnail_image_path", type="string"),
 *               @OA\Property(property="image_path", type="string")
 *           )
 *       ),
 *      @OA\Property(
 *          property="amenities",
 *          type="array",
 *          @OA\Items(
 *              type="object",
 *              @OA\Property(property="uuid", type="string", format="uuid"),
 *              @OA\Property(property="name", type="string"),
 *              @OA\Property(property="description", type="string"),
 *              @OA\Property(property="banner_image_path", type="string"),
 *              @OA\Property(property="thumbnail_image_path", type="string"),
 *              @OA\Property(property="image_path", type="string")
 *          )
 *      ),
 *     @OA\Property(
 * property="category",
 * ref="#/components/schemas/CategoryOpen"
 * ),
 *     @OA\Property(
 *    property="location",
 *    ref="#/components/schemas/LocationOpen"
 *    ),
 *       @OA\Property(
 *    property="developer",
 *    ref="#/components/schemas/DeveloperOpen"
 *    ),
 *     @OA\Property(
 *    property="project",
 *    ref="#/components/schemas/ProjectOpen"
 *    ),
 *     @OA\Property(
 *     property="user",
 *     ref="#/components/schemas/UserOpen"
 *     ),
 *
 *     @OA\Property(
 *           property="portals",
 *           type="array",
 *      @OA\Items(
 *          type="object",
 *      @OA\Property(property="name", type="string"),
 *     @OA\Property(property="slug", type="string"),
 *     @OA\Property(property="thumbnail_image_path", type="string")
 *          )
 *     ),
 *
 *      @OA\Property(
 *          property="gallery",
 *          type="array",
 *     @OA\Items(
 *      type="string",
 *     format="uri"
 *     )
 *      ),
 *      @OA\Property(
 *          property="floorPlans",
 *          type="array",
 *     @OA\Items(
 *      type="string",
 *     format="uri"
 *     )
 *      )
 *  )
 *
 * @OA\Schema(
 *     schema="UserOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="first_name", type="string"),
 *     @OA\Property(property="last_name", type="string"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="email", type="string"),
 *     @OA\Property(property="designation", type="string"),
 *     @OA\Property(property="mobile", type="string"),
 *
 * )
 * @OA\Schema(
 *     schema="ViewOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="AmenityOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="CategoryOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="LocationOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="short_name", type="string", nullable=true),
 *     @OA\Property(property="alias_name", type="string", nullable=true),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="longitude", type="number", format="float", nullable=true),
 *     @OA\Property(property="latitude", type="number", format="float", nullable=true),
 *     @OA\Property(property="full_path", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="DeveloperOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="full_name", type="string", nullable=true),
 *     @OA\Property(property="website_url", type="string", nullable=true),
 *     @OA\Property(property="address", type="string", nullable=true),
 *     @OA\Property(property="address_line_1", type="string", nullable=true),
 *     @OA\Property(property="address_line_2", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true),
 *     @OA\Property(property="main_developer", type="boolean", nullable=true),
 *     @OA\Property(property="po_box", type="string", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="ProjectOpen",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="permit_number", type="string", nullable=true),
 *     @OA\Property(property="permit_issue_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="permit_expiry_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="website_url", type="string", nullable=true),
 *     @OA\Property(property="slug", type="string"),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="short_description", type="string", nullable=true),
 *     @OA\Property(property="delivery_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="sale_start_date", type="string", format="date", nullable=true),
 *     @OA\Property(property="number_of_buildings", type="integer", nullable=true),
 *     @OA\Property(property="government_fee_per", type="number", format="float", nullable=true),
 *     @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *     @OA\Property(property="image_path", type="string", nullable=true),
 *     @OA\Property(property="banner_image_path", type="string", nullable=true),
 *     @OA\Property(property="latitude", type="number", format="float", nullable=true),
 *     @OA\Property(property="longitude", type="number", format="float", nullable=true),
 *     @OA\Property(property="on_booking", type="number", format="float", nullable=true),
 *     @OA\Property(property="on_construction", type="number", format="float", nullable=true),
 *     @OA\Property(property="on_handover", type="number", format="float", nullable=true)
 * )
 * @OA\Schema(
 *       schema="User",
 *       title="User Model",
 *       @OA\Property(property="id", type="integer"),
 *       @OA\Property(property="uuid", type="string"),
 *       @OA\Property(property="name", type="string"),
 *       @OA\Property(property="email", type="string"),
 *       @OA\Property(property="created_at", type="string", format="date-time"),
 *       @OA\Property(property="updated_at", type="string", format="date-time")
 *   )
 *
 * @OA\Schema(
 *      schema="DeveloperMini",
 *      @OA\Property(property="id", type="integer"),
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string"),
 *      @OA\Property(property="slug", type="string"),
 *      @OA\Property(property="full_name", type="string"),
 *      @OA\Property(property="main_developer", type="boolean"),
 *      @OA\Property(property="logo_path", type="string", nullable=true),
 *      @OA\Property(property="status", type="string"),
 *      @OA\Property(property="active", type="boolean")
 *  )
 * @OA\Schema(
 *      schema="AmenityMini",
 *      @OA\Property(property="id", type="integer"),
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string"),
 *      @OA\Property(property="slug", type="string")
 *  )
 * @OA\Schema(
 *      schema="Category",
 *      @OA\Property(property="id", type="integer"),
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string"),
 *      @OA\Property(property="slug", type="string"),
 *      @OA\Property(property="description", type="string", nullable=true),
 *      @OA\Property(property="color_code", type="string", nullable=true),
 *      @OA\Property(property="icon", type="string", nullable=true),
 *      @OA\Property(property="badge", type="string", nullable=true),
 *      @OA\Property(property="model", type="string", nullable=true),
 *      @OA\Property(property="thumbnail_image_path", type="string", nullable=true),
 *      @OA\Property(property="image_path", type="string", nullable=true),
 *      @OA\Property(property="banner_image_path", type="string", nullable=true),
 *      @OA\Property(property="display_order", type="integer", nullable=true),
 *      @OA\Property(property="type_id", type="string", format="uuid", nullable=true),
 *      @OA\Property(property="meta", type="object", nullable=true),
 *      @OA\Property(property="active", type="boolean"),
 *      @OA\Property(property="created_at", type="string", format="date-time"),
 *      @OA\Property(property="created_by_id", type="string", format="uuid", nullable=true),
 *      @OA\Property(property="updated_at", type="string", format="date-time"),
 *      @OA\Property(property="updated_by_id", type="string", format="uuid", nullable=true)
 *  )
 *
  * @OA\Schema(
  *     schema="Project",
  *     @OA\Property(property="uuid", type="string"),
  *     @OA\Property(property="name", type="string"),
  *     @OA\Property(property="description", type="string"),
  *     @OA\Property(property="permit_number", type="string"),
  *     @OA\Property(property="status", type="string"),
  *     @OA\Property(property="active", type="boolean"),
  *     @OA\Property(property="created_at", type="string", format="date-time"),
  *     @OA\Property(property="updated_at", type="string", format="date-time"),
  *     @OA\Property(
  *         property="developer",
  *         ref="#/components/schemas/DeveloperMini"
  *     ),
  *     @OA\Property(
  *         property="amenities",
  *         type="array",
  *         @OA\Items(ref="#/components/schemas/AmenityMini")
  *     ),
  *     @OA\Property(
  *         property="categories",
  *         type="array",
  *         @OA\Items(ref="#/components/schemas/Category")
  *     )
  * )
 *
 * @OA\Schema(
 *      schema="StateMini",
 *      @OA\Property(property="id", type="integer"),
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string")
 *  )
 * @OA\Schema(
 *      schema="CountryMini",
 *      @OA\Property(property="id", type="integer"),
 *      @OA\Property(property="uuid", type="string", format="uuid"),
 *      @OA\Property(property="name", type="string"),
 *      @OA\Property(property="currency", type="string")
 *  )
 * @OA\Schema(
 *       schema="ProjectMini",
 *       @OA\Property(property="id", type="integer"),
 *       @OA\Property(property="uuid", type="string", format="uuid"),
 *       @OA\Property(property="name", type="string"),
 *       @OA\Property(property="full_name", type="string", nullable=true),
 *       @OA\Property(property="slug", type="string"),
 *       @OA\Property(property="title", type="string", nullable=true),
 *       @OA\Property(property="status", type="string"),
 *       @OA\Property(property="permit_number", type="string", nullable=true),
 *       @OA\Property(property="permit_issue_date", type="string", format="date", nullable=true),
 *       @OA\Property(property="permit_expiry_date", type="string", format="date", nullable=true),
 *       @OA\Property(property="permit_qr_image", type="string", nullable=true),
 *       @OA\Property(property="permit_validity", type="boolean", nullable=true),
 *       @OA\Property(
 *           property="developer",
 *           ref="#/components/schemas/DeveloperMini",
 *           nullable=true
 *       ),
 *       @OA\Property(property="active", type="boolean")
 *  )
 * @OA\Schema(
 *     schema="LeadListResource",
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="first_name", type="string"),
 *     @OA\Property(property="last_name", type="string"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="email", type="string", format="email"),
 *     @OA\Property(property="mobile", type="string"),
 *     @OA\Property(property="phone", type="string"),
 *     @OA\Property(property="whatsapp", type="string"),
 *     @OA\Property(property="additional_mobile", type="string"),
 *     @OA\Property(property="additional_email", type="string"),
 *     @OA\Property(property="company", type="string"),
 *     @OA\Property(property="date_of_birth", type="string", format="date"),
 *     @OA\Property(property="minimum_budget", type="number"),
 *     @OA\Property(property="maximum_budget", type="number"),
 *     @OA\Property(property="passport_number", type="string"),
 *     @OA\Property(property="passport_expiry", type="string", format="date"),
 *     @OA\Property(property="gender", type="string"),
 *     @OA\Property(property="is_archived", type="boolean"),
 *     @OA\Property(property="source", ref="#/components/schemas/SourceMini"),
 *     @OA\Property(property="status", ref="#/components/schemas/StatusMini"),
 *     @OA\Property(property="medium", ref="#/components/schemas/MediumMini"),
 *     @OA\Property(property="meta", type="object"),
 *     @OA\Property(property="note", type="string"),
 *     @OA\Property(property="score_meta", type="object"),
 *     @OA\Property(property="active", type="boolean"),
 *     @OA\Property(property="user", ref="#/components/schemas/UserMini"),
 *     @OA\Property(property="offering_type", ref="#/components/schemas/OfferingTypeMini"),
 *     @OA\Property(property="lead_type", type="string"),
 *     @OA\Property(property="contact_method", type="string"),
 *     @OA\Property(property="finance", type="string"),
 *     @OA\Property(property="country", ref="#/components/schemas/CountryMini"),
 *     @OA\Property(property="nationality", ref="#/components/schemas/CountryMini"),
 *     @OA\Property(property="city", ref="#/components/schemas/CountryMini"),
 *     @OA\Property(property="state", ref="#/components/schemas/StateMini"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 *
 * @OA\Schema(
 *     schema="StatusMini",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string")
 * )
 *
 * @OA\Schema(
 *     schema="MediumMini",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string")
 * )
 *
 * @OA\Schema(
 *     schema="UserMini",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="email", type="string", format="email")
 * )
 *
 * @OA\Schema(
 *     schema="OfferingTypeMini",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="uuid", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string")
 * )
 *
 * @OA\Schema(
 *     schema="Lead",
 *     type="object",
 *     @OA\Property(property="uuid", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="first_name", type="string", maxLength=100, example="John"),
 *     @OA\Property(property="last_name", type="string", maxLength=100, nullable=true, example="Doe"),
 *     @OA\Property(property="name", type="string", maxLength=100, nullable=true, example="John Doe"),
 *     @OA\Property(property="email", type="string", format="email", maxLength=100, nullable=true, example="john@example.com"),
 *     @OA\Property(property="mobile", type="string", maxLength=100, nullable=true, example="+1234567890"),
 *     @OA\Property(property="phone", type="string", maxLength=100, nullable=true, example="+1987654321"),
 *     @OA\Property(property="whatsapp", type="string", maxLength=100, nullable=true, example="+1234567890"),
 *     @OA\Property(property="additional_mobile", type="string", maxLength=100, nullable=true),
 *     @OA\Property(property="additional_email", type="string", format="email", maxLength=100, nullable=true),
 *     @OA\Property(property="company", type="string", maxLength=100, nullable=true),
 *     @OA\Property(property="date_of_birth", type="string", format="date", nullable=true),
 *     @OA\Property(property="minimum_budget", type="integer", nullable=true),
 *     @OA\Property(property="maximum_budget", type="integer", nullable=true),
 *     @OA\Property(property="passport_number", type="string", maxLength=100, nullable=true),
 *     @OA\Property(property="passport_expiry", type="string", format="date", nullable=true),
 *     @OA\Property(property="gender", type="string", enum={"Male", "Female", "Other"}, nullable=true),
 *     @OA\Property(property="is_archived", type="boolean", nullable=true),
 *     @OA\Property(
 *         property="source",
 *         ref="#/components/schemas/SourceMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="status",
 *         ref="#/components/schemas/StatusMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="medium",
 *         ref="#/components/schemas/MediumMini",
 *         nullable=true
 *     ),
 *     @OA\Property(property="meta", type="object", nullable=true),
 *     @OA\Property(property="note", type="string", nullable=true),
 *     @OA\Property(property="score_meta", type="object", nullable=true),
 *     @OA\Property(property="active", type="boolean", nullable=true),
 *     @OA\Property(
 *         property="user",
 *         ref="#/components/schemas/User",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="offering_type",
 *         ref="#/components/schemas/OfferingTypeMini",
 *         nullable=true
 *     ),
 *     @OA\Property(property="lead_type", type="string", enum={"General", "Listing", "Campaign"}, nullable=true),
 *     @OA\Property(property="contact_method", type="string", enum={"Call", "Email", "WhatsApp"}, nullable=true),
 *     @OA\Property(property="finance", type="string", enum={"Cash", "Mortgage", "Mortgage Approved"}, nullable=true),
 *     @OA\Property(
 *         property="country",
 *         ref="#/components/schemas/CountryMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="nationality",
 *         ref="#/components/schemas/CountryMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="city",
 *         ref="#/components/schemas/CityMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="state",
 *         ref="#/components/schemas/StateMini",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="createdBy",
 *         ref="#/components/schemas/User",
 *         nullable=true
 *     ),
 *     @OA\Property(
 *         property="updatedBy",
 *         ref="#/components/schemas/User",
 *         nullable=true
 *     ),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 * @OA\Schema(
 *     schema="SourceMini",
 *     title="Source Mini",
 *     description="Mini source model",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="uuid", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 *     @OA\Property(property="name", type="string", example="Website"),
 *     @OA\Property(property="slug", type="string", example="website"),
 *     @OA\Property(property="model", type="string", example="Lead"),
 *     @OA\Property(property="display_order", type="integer", example=1),
 *     @OA\Property(property="active", type="boolean", example=true),
 *     @OA\Property(property="entity_id", type="integer", example=1)
 * )
 *
 * @OA\Schema(
 *      schema="CityMini",
 *      title="City Mini",
 *      description="Mini resource representation of a city",
 *      type="object",
 *      @OA\Property(
 *          property="id",
 *          type="integer",
 *          format="int64",
 *          description="City ID"
 *      ),
 *      @OA\Property(
 *          property="uuid",
 *          type="string",
 *          format="uuid",
 *          description="City UUID"
 *      ),
 *      @OA\Property(
 *          property="name",
 *          type="string",
 *          description="City name"
 *      )
 *  )
 */



class BaseDoc
{
    // Class can be empty, annotations are in the docblock
}






