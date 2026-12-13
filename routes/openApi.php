<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OpenApi\Listing\ListingOpenApiController;

Route::apiResource('listings', ListingOpenApiController::class)->names('open.listings');
