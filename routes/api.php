<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\AdminAccountController;
use App\Http\Controllers\Api\v1\AdminController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\TechnicianController;
use App\Http\Controllers\Api\v1\WebsiteCmsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public Website Inquiry Submission (Rate-limited)
    Route::post('public/inquiries', [WebsiteCmsController::class, 'submitPublicInquiry'])
        ->middleware('throttle:12,1');

    // Authentication Module
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('change-password', [AuthController::class, 'changePassword'])->middleware('auth:sanctum');
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    // Admin Dashboard Operations (Protected by Sanctum and AdminMiddleware)
    Route::prefix('admin')->middleware(['auth:sanctum', 'role.admin'])->group(function () {
        Route::get('users/admins', [AdminAccountController::class, 'index']);
        Route::post('users/admins', [AdminAccountController::class, 'store']);
        Route::post('users/register', [AdminController::class, 'registerTechnician']);
        Route::get('users/technicians', [AdminController::class, 'listTechnicians']);
        Route::post('users/{id}/reset-password', [AdminController::class, 'resetTechnicianPassword']);
        
        Route::post('jobs', [AdminController::class, 'createJob']);
        Route::get('jobs', [AdminController::class, 'listJobs']);
        Route::get('jobs/{job}/dispatch', [AdminController::class, 'dispatchJob']);
        Route::patch('jobs/{job}/dispatch', [AdminController::class, 'correctDispatch']);
        Route::get('jobs/{job}/photos', [\App\Http\Controllers\Api\V1\JobPhotoController::class, 'index']);
        Route::get('jobs/{job}/photos/{photo}', [\App\Http\Controllers\Api\V1\JobPhotoController::class, 'show']);
        
        Route::get('logs/time-tracking', [AdminController::class, 'listTimeTrackingLogs']);
        Route::post('logs/time-tracking/{timeLog}/close-missed-checkout', [AdminController::class, 'closeMissedCheckout']);
        Route::post('logs/time-tracking/{id}/override', [AdminController::class, 'overrideTimeLog']);
        
        Route::get('leaves', [\App\Http\Controllers\Api\V1\LeaveRequestController::class, 'index']);
        Route::post('leaves/{id}/status', [\App\Http\Controllers\Api\V1\LeaveRequestController::class, 'updateStatus']);

        // Website Content Manager (CMS)
        Route::get('cms/content', [WebsiteCmsController::class, 'show']);
        Route::put('cms/content', [WebsiteCmsController::class, 'update']);
        Route::post('cms/upload', [WebsiteCmsController::class, 'uploadImage']);
        Route::post('cms/reset', [WebsiteCmsController::class, 'reset']);
        Route::patch('cms/inquiries/{id}', [WebsiteCmsController::class, 'updateInquiry']);
        Route::delete('cms/inquiries/{id}', [WebsiteCmsController::class, 'destroyInquiry']);

        // Teams
        Route::apiResource('teams', \App\Http\Controllers\Api\V1\TeamController::class);
        Route::post('teams/{id}/sync-members', [\App\Http\Controllers\Api\V1\TeamController::class, 'syncMembers']);

        // Workshops
        Route::apiResource('workshops', \App\Http\Controllers\Api\V1\WorkshopController::class);
        Route::get('workshops/{workshop}/allocations', [\App\Http\Controllers\Api\V1\WorkshopController::class, 'allocations']);
        Route::patch('workshops/{workshop}/allocations/{allocation}', [\App\Http\Controllers\Api\V1\WorkshopController::class, 'updateAllocation']);
        Route::post('workshops/{workshop}/allocations/{allocation}/cancel', [\App\Http\Controllers\Api\V1\WorkshopController::class, 'cancelAllocation']);
        Route::post('workshops/allocate', [\App\Http\Controllers\Api\V1\WorkshopController::class, 'allocate']);
    });

    // Mobile App Operations (Protected by Sanctum and TechnicianMiddleware)
    Route::prefix('tech')->middleware(['auth:sanctum', 'role.technician'])->group(function () {
        Route::get('jobs/assigned', [TechnicianController::class, 'assignedJobs']);
        Route::get('jobs/{id}', [TechnicianController::class, 'jobDetails']);
        Route::post('jobs/{id}/accept', [TechnicianController::class, 'accept']);
        Route::post('jobs/{id}/start-route', [TechnicianController::class, 'startRoute']);
        Route::post('jobs/{id}/check-in', [TechnicianController::class, 'checkIn']);
        Route::post('jobs/{id}/check-out', [TechnicianController::class, 'checkOut']);
        Route::post('jobs/{id}/pause', [\App\Http\Controllers\Api\V1\JobSessionController::class, 'pause']);
        Route::post('jobs/{id}/resume', [\App\Http\Controllers\Api\V1\JobSessionController::class, 'resume']);
        Route::post('jobs/{job}/photos', [\App\Http\Controllers\Api\V1\JobPhotoController::class, 'upload']);
        Route::post('location', [TechnicianController::class, 'updateLocation']);
        Route::get('logs/time-tracking', [TechnicianController::class, 'myTimeLogs']);
        Route::get('logs/overtime-summary', [TechnicianController::class, 'overtimeSummary']);
        
        Route::get('leaves', [\App\Http\Controllers\Api\V1\LeaveRequestController::class, 'myLeaves']);
        Route::post('leaves', [\App\Http\Controllers\Api\V1\LeaveRequestController::class, 'apply']);
    });

});
