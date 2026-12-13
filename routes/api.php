<?php

use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Amenity\AmenityApiController;
use App\Http\Controllers\Api\Auth\AuthApiController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Bath\BathApiController;
use App\Http\Controllers\Api\Bed\BedApiController;
use App\Http\Controllers\Api\Category\CategoryApiController;
use App\Http\Controllers\Api\City\CityApiController;
use App\Http\Controllers\Api\Contact\ContactApiController;
use App\Http\Controllers\Api\Country\CountryApiController;
use App\Http\Controllers\Api\Dashboard\DashboardApiController;
use App\Http\Controllers\Api\Developer\DeveloperApiController;
use App\Http\Controllers\Api\Download\DownloadApiController;
use App\Http\Controllers\Api\Entity\EntityApiController;
use App\Http\Controllers\Api\Favourite\FavouriteApiController;
use App\Http\Controllers\Api\Lead\LeadApiController;
use App\Http\Controllers\Api\Listing\ListingApiController;
use App\Http\Controllers\Api\OfferingType\OfferingTypeApiController;
use App\Http\Controllers\Api\Permission\PermissionApiController;
use App\Http\Controllers\Api\Portal\PortalApiController;
use App\Http\Controllers\Api\Project\ProjectApiController;
use App\Http\Controllers\Api\Project\ProjectCategoryBedApiController;
use App\Http\Controllers\Api\Project\ProjectPaymentPlanApiController;
use App\Http\Controllers\Api\Role\RoleApiController;
use App\Http\Controllers\Api\State\StateApiController;
use App\Http\Controllers\Api\Status\StatusApiController;
use App\Http\Controllers\Api\User\UserApiController;
use App\Http\Controllers\Api\View\ViewApiController;
use App\Http\Controllers\Api\Event\EventApiController;
use App\Http\Controllers\Api\Location\LocationApiController;
use App\Http\Controllers\Api\External\Project\ProjectExternalApiController;
use App\Http\Controllers\Api\External\Developer\DeveloperExternalApiController;
use App\Http\Controllers\Api\External\Lead\LeadExternalApiController;
use App\Http\Controllers\Api\External\Entity\EntityExternalApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use App\Http\Middleware\CustomValidateSignature;
use  App\Http\Controllers\Api\Aro\AroApiController;

//EXTERNAL API CONTROLLERS
use App\Http\Controllers\Api\External\User\UserExternalApiController;



Route::get('all-mapped-locations', [LocationApiController::class, 'getAllMappedLocations']);


Route::get('/test-url', function () {
    $user = \App\Models\User::first(); // test with a known user
    $expires = now()->addMinutes(60);
    $hash = sha1($user->getEmailForVerification());

    $url= URL::temporarySignedRoute(
        'api.verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
    );

    return $url;
});


    
Route::get('/email/verify/{id}/{hash}', [AuthApiController::class, 'emailVerification'])
    ->middleware([
        \App\Http\Middleware\PrependBackendToRequestUri::class, // fix the URI
    ])
    ->name('api.verification.verify');
    

Route::post('/send-email-verification-link', [EmailVerificationController::class, 'resendByEmail']);


// Resend verification email
Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return response()->json(['message' => 'Your email is already verified. You can log in directly.'], 200);
    }
    $request->user()->sendEmailVerificationNotification();
    return response()->json(['message' => 'Verification link sent!']);
})->middleware(['throttle:6,1'])->name('verification.send');




Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:3,1'); // 3 requests per 1 minutes;
Route::post('/reset-password', [PasswordResetController::class, 'reset']);

Route::post('/updateUserData', [AroApiController::class, 'updateData']);
Route::match(["get", "post"], 'aro-login-generate-token', [AroApiController::class, 'aroLoginGenerateToken']);
Route::match(["get", "post"], 'aro-login-get-auth', [AroApiController::class, 'aroLogin'])->name('aro-login-get-auth');


Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Permissions
    Route::resource('permissions', PermissionApiController::class);
    Route::get('permissions-by-role', [PermissionApiController::class, 'getPermissionsByRole']);
    Route::post('assign-permission', [PermissionApiController::class, 'assignPermission']);
    Route::post('sync-permissions-to-all-entities', [PermissionApiController::class, 'syncPermissionsToAllEntities']);
    Route::get('user-permissions', [AuthApiController::class, 'getPermissions']);

    // Entities
    Route::apiResource('entities', EntityApiController::class);
    Route::get('get-entity-users', [EntityApiController::class, 'getEntityUsers']);
    Route::get('get-entity-activity-logs', [EntityApiController::class, 'getEntityActivityLogs']);
    Route::get('get-entity-import-logs', [EntityApiController::class, 'getEntityImportLogs']);
    Route::get('get-entity-users/{entity}', [EntityApiController::class, 'getEntityUsers']);

    // Users
    Route::apiResource('users', UserApiController::class);
    Route::post('update-user-credentials', [UserApiController::class, 'updateCredentails']);
    Route::post('users/update-column/{uuid}', [UserApiController::class, 'updateColumn']);
    Route::get('get-user-activity-logs', [UserApiController::class, 'getUserActivityLogs']);
    Route::get('get-user-action-activity-logs', [UserApiController::class, 'getUserActionActivityLogs']);

    // Projects
    Route::resource('projects', ProjectApiController::class);
    Route::get('get-project-categories/{uuid}', [ProjectApiController::class, 'getProjectCategory']);
    Route::get('get-project-payment-plans/{uuid}', [ProjectApiController::class, 'getProjectPaymentPlans']);
    Route::post('create-project-category', [ProjectCategoryBedApiController::class, 'store']);
    Route::post('update-project-category', [ProjectCategoryBedApiController::class, 'update']);
    Route::post('delete-project-category-bed-item', [ProjectCategoryBedApiController::class, 'deleteProjectCategoryBedItem']);
    Route::post('delete-project-category', [ProjectCategoryBedApiController::class, 'deleteProjectCategory']);
    Route::post('delete-project-category-bed', [ProjectCategoryBedApiController::class, 'deleteProjectCategoryBed']);
    Route::post('add-project-payment-plan', [ProjectPaymentPlanApiController::class, 'store']);
    Route::post('update-project-payment-plan', [ProjectPaymentPlanApiController::class, 'update']);
    Route::post('delete-project-payment-plan', [ProjectPaymentPlanApiController::class, 'destroy']);
    Route::post('add-project-payment-plan-item-details', [ProjectPaymentPlanApiController::class, 'addProjectPaymentPlanItemDetail']);
    Route::post('update-project-payment-plan-item-details', [ProjectPaymentPlanApiController::class, 'updateProjectPaymentPlanItemDetail']);
    Route::post('delete-project-payment-plan-item', [ProjectPaymentPlanApiController::class, 'deleteProjectPaymentPlanItem']);
    Route::post('delete-project-payment-plan-item-detail', [ProjectPaymentPlanApiController::class, 'deleteProjectPaymentPlanItemDetail']);
    Route::get('get-project-activity-logs', [ProjectApiController::class, 'getProjectActivityLogs']);
    Route::post('update-project-amenities/{uuid}', [ProjectApiController::class, 'addProjectAmenities']);
    // Developers
    Route::apiResource('developers', DeveloperApiController::class);
    Route::get('get-developer-activity-logs', [DeveloperApiController::class, 'getDeveloperActivityLogs']);

    // Leads listing
    Route::apiResource('listings', ListingApiController::class);
    Route::post('update-listing-status/{uuid}', [ListingApiController::class, 'updateListingStatus']);
    Route::post('create-listing-note', [ListingApiController::class, 'createListingNote']);
    Route::post('check-listing-unit-duplication', [ListingApiController::class, 'checkListingUnitDuplication']);
    Route::get('get-listing-notes', [ListingApiController::class, 'getListingNotes']);
    Route::get('get-listing-floorplans', [ListingApiController::class, 'getListingFloorplans']);
    Route::get('get-listing-gallery', [ListingApiController::class, 'getListingGallery']);
    Route::get('get-listing-documents', [ListingApiController::class, 'getListingDocuments']);
    Route::get('get-listing-activity-logs', [ListingApiController::class, 'getListingActivityLogs']);
    Route::get('get-listing-status-history', [ListingApiController::class, 'getListingStatusHistory']);
    Route::get('get-listing-user-history', [ListingApiController::class, 'getListingUserHistory']);
    Route::post('add-listing-files', [ListingApiController::class, 'addListingFiles']);
    Route::post('update-listing-files', [ListingApiController::class, 'updateListingFiles']);
    Route::post('remove-listing-files', [ListingApiController::class, 'deleteListingFiles']);
    Route::get('find-property-finder-location', [ListingApiController::class, 'findPropertyFinderLocation']);


    // Permissions
    Route::resource('permissions', PermissionApiController::class);
    Route::get('permissions-by-role', [PermissionApiController::class, 'getPermissionsByRole']);
    Route::post('assign-permission', [PermissionApiController::class, 'assignPermission']);

    // Leads Module
    Route::resource('leads', LeadApiController::class);
    Route::post('create-lead-note', [LeadApiController::class, 'createLeadNote']);
    Route::get('get-lead-notes', [LeadApiController::class, 'getLeadNotes']);
    Route::post('create-lead-preference', [LeadApiController::class, 'createLeadPreference']);
    Route::get('get-lead-preferences', [LeadApiController::class, 'getLeadPreferences']);
    Route::post('delete-lead-preference', [LeadApiController::class, 'deleteLeadPreferences']);
    Route::get('get-lead-activity-logs', [LeadApiController::class, 'getLeadActivityLogs']);
    Route::get('get-lead-listings', [LeadApiController::class, 'getLeadListings']);
    Route::get('get-lead-status-history', [LeadApiController::class, 'getLeadStatusHistory']);
    Route::get('get-lead-user-history', [LeadApiController::class, 'getLeadUserHistory']);
    Route::get('get-lead-events', [LeadApiController::class, 'getLeadEvents']);
    Route::get('get-leads-events', [LeadApiController::class, 'getLeadsEvents']);
    Route::post('create-lead-event', [LeadApiController::class, 'createLeadEvent']);
    Route::post('update-lead-event/{id}', [LeadApiController::class, 'updateLeadEvent']);


    Route::apiResource('offering-types', OfferingTypeApiController::class);
    Route::apiResource('statuses', StatusApiController::class);
    Route::apiResource('countries', CountryApiController::class);
    Route::apiResource('states', StateApiController::class);
    Route::apiResource('cities', CityApiController::class);
    Route::apiResource('beds', BedApiController::class);
    Route::apiResource('baths', BathApiController::class);
    Route::apiResource('favourites', FavouriteApiController::class);
    Route::apiResource('downloads', DownloadApiController::class);
    Route::apiResource('amenities', AmenityApiController::class);
    Route::apiResource('views', ViewApiController::class);
    Route::apiResource('portals', PortalApiController::class);
    Route::apiResource('categories', CategoryApiController::class);
    Route::apiResource('locations', LocationApiController::class);
    Route::get('get-location-activity-logs', [LocationApiController::class, 'getLocationActivityLogs']);
    Route::apiResource('events', EventApiController::class);
    Route::get('roles', [RoleApiController::class, 'index']);


    Route::group(['prefix' => 'dashboard'], function () {
        Route::get('/', [DashboardApiController::class, 'index']);
    });

    Route::group(['prefix' => 'external'], function () {
        Route::apiResource('users', UserExternalApiController::class);
        Route::apiResource('projects', ProjectExternalApiController::class);
        Route::apiResource('developers', DeveloperExternalApiController::class);
        Route::apiResource('leads', LeadExternalApiController::class);
        Route::apiResource('entities', EntityExternalApiController::class);
    });
});


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
