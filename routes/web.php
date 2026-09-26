<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BloodRequestController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;

use Illuminate\Support\Facades\Route;

// -------------------- Landing pages --------------------
Route::get('/',      fn () => view('landingPage.home'));
Route::get('/about', fn () => view('landingPage.about'))->name('about');
Route::get('/faq',   fn () => view('landingPage.faq'))->name('faq');

Route::get('/dashboard', fn () => view('ui.dashboard'))
    ->middleware(['auth', 'verified'])->name('dashboard');

// -------------------- Logged-in user routes --------------------
Route::middleware('auth')->group(function () {
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('requests', BloodRequestController::class);
    Route::resource('organizations', OrganizationController::class)->only(['create', 'store', 'show']);

    Route::prefix('ui')->name('ui.')->group(function () {
        Route::view('/dashboard',            'ui.dashboard')->name('dashboard');
        Route::view('/donation-history',     'ui.donation-history')->name('donation-history');
        Route::view('/request-donation',     'ui.request-donation')->name('request-donation');
        Route::view('/my-requests',          'ui.my-requests')->name('my-requests');
        Route::view('/profile',              'ui.profile')->name('profile');
        Route::view('/activity-log',         'ui.activity-log')->name('activity-log');
        Route::view('/findDonationDrive',    'ui.findDonationDrive')->name('findDonationDrive');
        Route::view('/donationDriveDetails', 'ui.donationDriveDetails')->name('donationDriveDetails');
        Route::view('/requestForm',          'ui.donationDriveDetails')->name('requestForm');
    });
});

// -------------------- Admin routes --------------------
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {

    // Pages
    Route::get('/',              [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/organizations', [OrganizationController::class, 'adminIndex'])->name('organizations.index');
    Route::get('/donors',        [DonorController::class, 'index'])->name('donors.index');
    Route::get('/users',         [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}',  [UserController::class, 'show'])->name('users.show');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');

    // Organization actions
    Route::post('organizations/{organization}/approve', [OrganizationController::class, 'approve'])->name('organizations.approve');
    Route::post('organizations/{organization}/reject',  [OrganizationController::class, 'reject'])->name('organizations.reject');

    // Donor actions
    Route::post('donors/{donor}/approve', [DonorController::class, 'approve'])->name('donors.approve');
    Route::post('donors/{donor}/reject',  [DonorController::class, 'reject'])->name('donors.reject');

    // User actions — no suspend, no status column on users
    Route::patch('users/{user}/role', [UserController::class, 'changeRole'])->name('users.role');
    Route::delete('users/{user}',     [UserController::class, 'destroy'])->name('users.destroy');
});



require __DIR__.'/auth.php';