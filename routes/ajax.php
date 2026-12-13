<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Ajax\AjaxApiController;
/*
|--------------------------------------------------------------------------
| Ajax Routes
|--------------------------------------------------------------------------
*/


Route::middleware(['auth:sanctum'])->group(function () {
  // add prefix to all the routes as dashboar
  Route::prefix('ajax')->group(function () {
    Route::controller(AjaxApiController::class)->group(function () {

      Route::get('/create-excel-for-deal/{uuid}', 'CreateExcelForDeal');

      Route::get('/roles', 'getRoles')->name('ajax.roles');
      Route::get('/states', 'getStates')->name('ajax.states');
      Route::get('/cities', 'getCities')->name('ajax.cities');
      Route::get('/mediums', 'getMediums')->name('ajax.mediums');
      Route::get('/listings', 'getListings')->name('ajax.listings');
      Route::get('/statuses', 'getStatuses')->name('ajax.statuses');
      Route::get('/models', 'getModels')->name('ajax.models');
      Route::get('/projects', 'getProjects')->name('ajax.projects');
      Route::get('/portals', 'getPortals')->name('ajax.portals');
      Route::get('/types', 'getTypes')->name('ajax.types');
      Route::get('/event-types', 'getEventTypes')->name('ajax.eventTypes');
      Route::get('/sources', 'getSources')->name('ajax.sources');
      Route::get('/categories', 'getCategories')->name('ajax.categories');
      Route::get('/developers', 'getDevelopers')->name('ajax.developers');
      Route::get('/users', 'getUsers')->name('ajax.users');
      Route::get('/leads', 'getLeads')->name('ajax.leads');
      Route::get('/manager-users', 'getManagerUsers')->name('ajax.getManagerUsers');
      Route::get('/all-users', 'getAllUsers')->name('ajax.getAllUsers');
      Route::get('/parent-users', 'getParentUsers')->name('ajax.parentUsers');
      Route::get('/departments', 'getDepartments')->name('ajax.departments');

      Route::get('/activity-logs', 'getActivityLogs')->name('ajax.activityLogs');
      Route::get('/user-activity-logs', 'getUserActivityLogs')->name('ajax.userActivityLogs');
      //Route::get('/contact-activity-logs', 'getContactActivityLogs')->name('ajax.contactActivityLogs');
      Route::post('/upload-media', 'uploadMedia')->name('ajax.uploadMedia');
      Route::post('/get-user-by-type', 'getUserByType')->name('ajax.getUserByType');
      Route::post('/get-telegram-username', 'getUserTelegramUserName')->name('ajax.get.telegram.username');
      Route::get('/locations', 'getLocations')->name('ajax.getLocations');
      Route::get('/get-related-entities', 'getRelatedEntities')->name('ajax.getRelatedEntities');
      Route::get('/get-listing-statuses', 'getListingStatuses')->name('ajax.getListingStatuses');
      Route::get('/get-listing-states', 'getListingStates')->name('ajax.getListingStates');
      Route::get('/get-listing-constants', 'getListingConstants')->name('ajax.getListingConstants');
      Route::get('/entities', 'getEntities')->name('ajax.getEntities');
      Route::get('/settings', 'getSettings')->name('ajax.getSettings');
      Route::post('/save-settings', 'saveSettings')->name('ajax.saveSettings');
      Route::get('/mailbox-providers', 'getMailboxProviders')->name('ajax.mailbox-providers');
      Route::get('/companies', 'getCompanies')->name('ajax.companies');


      Route::get('/countries', 'getCountries')->name('ajax.countries');
      Route::get('/states-by-country', 'getStatesByCountry')->name('ajax.statesByCountry');
      Route::get('/cities-by-state', 'getCitiesByState')->name('ajax.getCitiesByState');
      Route::get('/languages', 'getLanguages')->name('ajax.languages');
      Route::get('/beds', 'getBeds')->name('ajax.beds');
      Route::get('/baths', 'getBaths')->name('ajax.baths');
      Route::get('/views', 'getViews')->name('ajax.views');
      Route::get('/zones', 'getZones')->name('ajax.zones');
      Route::get('/amenities', 'getAmenities')->name('ajax.amenities');
      Route::get('/offering-types', 'getOfferingTypes')->name('ajax.offering-types');

      Route::get('get-pf-location-data', 'fetchPfLocationData');
      Route::get('search-pf-location-data', 'searchPropertyFinderLocation');

      // Route::get('/statuses', 'getStatuses')->name('ajax.statuses');
    });
  });
});

// ajax routes without authentication
Route::prefix('ajax')->group(function () {
  Route::controller(AjaxApiController::class)->group(function () {
    
    
  });
});
