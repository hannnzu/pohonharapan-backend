<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\HomeController as ApiHomeController;
use App\Http\Controllers\Api\ProjectController as ApiProjectController;
use App\Http\Controllers\Api\DonationController as ApiDonationController;
use App\Http\Controllers\Api\AuthController as ApiAuthController;

Route::get('/home-stats', [ApiHomeController::class, 'index']);

Route::get('/projects', [ApiProjectController::class, 'index']);
Route::get('/projects/random', [ApiProjectController::class, 'randomProjectRedirect']);
Route::get('/projects/{slug}', [ApiProjectController::class, 'show']);

Route::post('/donations', [ApiDonationController::class, 'store']);
Route::post('/donations/{donation}/upload-proof', [ApiDonationController::class, 'uploadProof']);

Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);

use App\Http\Controllers\Api\AdminController as ApiAdminController;

Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [ApiAuthController::class, 'logout']);
    Route::get('/user', [ApiAuthController::class, 'user']);
    Route::delete('/user', [ApiAuthController::class, 'delete']);

    // Route::put('/user', [ApiAuthController::class, 'updateProfile']);

    Route::prefix('admin')->group(function () {
        Route::apiResource('projects', ApiAdminController::class);
        Route::post('projects/{id}/updates', [ApiAdminController::class, 'storeProjectUpdate']);
        Route::put('projects/{project}', [ApiAdminController::class, 'update']);
        Route::get('projects/{id}/updates', [ApiAdminController::class, 'getProjectUpdates']);
        Route::get('projects/{id}', [ApiAdminController::class, 'show']);
        Route::get('donations', [ApiAdminController::class, 'indexDonations']);
        Route::get('donations/{id}', [ApiAdminController::class, 'showDonation']);
        Route::put('donations/{id}/status', [ApiAdminController::class, 'updateDonationStatus']);
        Route::get('dashboard-stats', [ApiAdminController::class, 'dashboardStats']);
        Route::get('users/pending', [ApiAdminController::class, 'getPendingUsers']);
        Route::put('users/{id}/verify', [ApiAdminController::class, 'verifyUser']);
    });
});
