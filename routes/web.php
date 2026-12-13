<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthApiController;
Route::get('/', function () {
    return view('welcome');
});

// Route::middleware(['signed'])
//     ->prefix('')
//     ->name('api.verification.')
//     ->group(function () {
//         Route::get('/email/verify/{id}/{hash}', [AuthApiController::class, 'emailVerification'])
//             ->name('verify');
//     });