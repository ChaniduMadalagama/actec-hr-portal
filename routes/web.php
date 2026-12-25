<?php

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicSiteController::class, 'home'])->name('home');

Route::get('/admin', function () {
    return redirect('/dashboard');
})->name('admin');

Route::get('/login', function () {
    return view('login_page'); // We will create a gorgeous custom login blade view.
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
