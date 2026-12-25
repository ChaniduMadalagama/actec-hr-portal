<?php

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website Routes (KCK Ref & Air Conditioners — No Blog)
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('site.about');
Route::get('/why-choose', [PublicSiteController::class, 'whyChoose'])->name('site.why-choose');
Route::get('/services', [PublicSiteController::class, 'services'])->name('site.services');
Route::get('/services-details', [PublicSiteController::class, 'serviceDetails'])->name('site.service-details.default');
Route::get('/services/{slug}', [PublicSiteController::class, 'serviceDetails'])->name('site.service-details');
Route::get('/projects', [PublicSiteController::class, 'projects'])->name('site.projects');
Route::get('/project-details', [PublicSiteController::class, 'projectDetails'])->name('site.project-details.default');
Route::get('/projects/{slug}', [PublicSiteController::class, 'projectDetails'])->name('site.project-details');
Route::get('/team', [PublicSiteController::class, 'team'])->name('site.team');
Route::get('/team-details', [PublicSiteController::class, 'teamDetails'])->name('site.team-details.default');
Route::get('/team/{slug}', [PublicSiteController::class, 'teamDetails'])->name('site.team-details');
Route::get('/pricing', [PublicSiteController::class, 'pricing'])->name('site.pricing');
Route::get('/faq', [PublicSiteController::class, 'faq'])->name('site.faq');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('site.contact');

/*
|--------------------------------------------------------------------------
| Admin & Dispatch Portal Routes
|--------------------------------------------------------------------------
*/

Route::redirect('/admin', '/dashboard')->name('admin');

Route::get('/login', function () {
    return view('login_page');
})->name('login');

Route::get('/dashboard', function () {
    return view('dashboard');
});

Route::get('/jobs', function () {
    return view('jobs');
});

Route::get('/jobs/create', function () {
    return view('create_job');
});

Route::get('/technicians', function () {
    return view('technicians');
});

Route::get('/time-logs', function () {
    return view('time_logs');
});

Route::get('/teams', function () {
    return view('teams');
});

Route::get('/workshops', function () {
    return view('workshops');
});

Route::view('/leaves', 'leaves');
Route::view('/team-access', 'team_access');

Route::get('/settings', function () {
    return view('settings');
});

Route::view('/website-cms', 'website_cms')->name('admin.website-cms');

Route::get('/analytics', function () {
    return view('analytics');
});

Route::get('/setup-db', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return "Database migrations completed successfully! <a href='/dashboard'>Go to Dashboard</a>";
    } catch (\Exception $e) {
        return "Migration failed: " . $e->getMessage();
    }
});
