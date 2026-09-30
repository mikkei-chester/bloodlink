<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BloodRequestController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\OrganizationRegisteredUserController;
use App\Http\Controllers\DonorRegisteredUserController;
use App\Http\Controllers\Organization\DashboardController as OrgDashboardController;

use Illuminate\Support\Facades\Route;


// ============================================================
// LANDING PAGES
// ============================================================

Route::get('/', fn () => view('landingPage.home'));
Route::get('/about', fn () => view('landingPage.about'))->name('about');
Route::get('/faq', fn () => view('landingPage.faq'))->name('faq');
Route::get('/find-drive', fn () => view('landingPage.find-drive'))->name('find-drive');


// ============================================================
// GENERAL DASHBOARD
// ============================================================

Route::get('/dashboard', fn () => view('ui.dashboard'))->middleware(['auth', 'verified'])->name('dashboard');


// ============================================================
// LOGGED-IN USER ROUTES
// ============================================================

Route::middleware('auth')->group(function () {

    // --------------------
    // Profile
    // --------------------

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');


    // --------------------
    // Blood Requests
    // --------------------

    Route::resource('requests', BloodRequestController::class);


    // --------------------
    // Organizations
    // --------------------

    Route::resource('organizations', OrganizationController::class)->only(['create', 'store', 'show']);


    // --------------------
    // User Interface Pages
    // --------------------

    Route::prefix('ui')->name('ui.')->group(function () {

        Route::view('/dashboard', 'ui.dashboard')->name('dashboard');
        Route::view('/donation-history', 'ui.donation-history')->name('donation-history');
        Route::get('/request-donation', [BloodRequestController::class, 'create'])->name('request-donation');
        Route::get('/my-requests', [BloodRequestController::class, 'myRequests'])->name('my-requests');
        Route::view('/profile', 'ui.profile')->name('profile');
        Route::view('/activity-log', 'ui.activity-log')->name('activity-log');
        Route::view('/findDonationDrive', 'ui.findDonationDrive')->name('findDonationDrive');
        Route::view('/donationDriveDetails', 'ui.donationDriveDetails')->name('donationDriveDetails');
        Route::view('/requestForm', 'ui.donationDriveDetails')->name('requestForm');
    });


    // --------------------
    // Become a Donor
    // --------------------

    Route::get('/become-donor', [DonorRegisteredUserController::class, 'create'])->name('donors.create');
    Route::post('/become-donor', [DonorRegisteredUserController::class, 'store'])->name('donors.store');
});


// ============================================================
// ADMIN ROUTES
// ============================================================

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {

        // --------------------
        // Admin Pages
        // --------------------

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/organizations', [OrganizationController::class, 'adminIndex'])->name('organizations.index');
        Route::get('/donors', [DonorController::class, 'index'])->name('donors.index');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');

        // --------------------
        // Organization Actions
        // --------------------

        Route::post('organizations/{organization}/approve',[OrganizationController::class, 'approve'])->name('organizations.approve');

        Route::post('organizations/{organization}/reject',[OrganizationController::class, 'reject'])->name('organizations.reject');


        // --------------------
        // Donor Actions
        // --------------------

        Route::post('donors/{donor}/approve',[DonorController::class, 'approve'])->name('donors.approve');

        Route::post('donors/{donor}/reject',[DonorController::class, 'reject'])->name('donors.reject');


        // --------------------
        // User Actions
        // --------------------

        Route::patch('users/{user}/role',[UserController::class, 'changeRole'])->name('users.role');
        Route::delete('users/{user}',[UserController::class, 'destroy'])->name('users.destroy');
    });


// ============================================================
// PUBLIC ORGANIZATION REGISTRATION
// ============================================================

Route::get('auth/registerOrganization',[OrganizationRegisteredUserController::class, 'create'])->name('auth.registerOrganization');
Route::post('auth/registerOrganization',[OrganizationRegisteredUserController::class, 'store']);


// ============================================================
// PUBLIC DONOR PROFILE
// ============================================================

Route::get('/donors/{donor}', function (\App\Models\DonorProfile $donor) {
    return view('donors.show', compact('donor'));
})->name('donors.show');


// ============================================================
// ORGANIZATION ROUTES
// ============================================================

Route::middleware('auth')->prefix('organization')->name('organization.')->group(function () {

        // --------------------
        // Dashboard
        // --------------------

        Route::get('/dashboard', [OrgDashboardController::class, 'index'])->name('dashboard');

        // --------------------
        // Blood Requests
        // --------------------

        Route::get('/blood-requests',[OrgDashboardController::class, 'bloodRequests'])->name('requests.index');
        Route::post('/requests/{bloodRequest}/priority',[OrgDashboardController::class, 'confirmPriority'])->name('requests.priority');
        Route::post('/requests/{bloodRequest}/dispatch', [OrgDashboardController::class, 'dispatchRequest'])->name('requests.dispatch');
        // --------------------
        // Blood Stock
        // --------------------

        Route::get('/blood-stock',[OrgDashboardController::class, 'stock'])->name('stock.index');
        Route::post('/blood-stock/intake',[OrgDashboardController::class, 'recordIntake'])->name('stock.intake');
        Route::post('/blood-stock',[OrgDashboardController::class, 'updateStock'])->name('stock.update');


        // --------------------
        // Donation Drives
        // --------------------

        Route::view('/donation-drive', 'organization.donation-drive')->name('drives.index');
        Route::post('/donation-drive',[OrgDashboardController::class, 'storeDrive'])->name('drives.store');
        Route::post('/donation-drive/{drive}/donations',[OrgDashboardController::class, 'logDonation'])->name('drives.log');

        // -------------------
        // Reports
        // -------------------
        Route::view('/drive-report', 'organization.donation-report')->name('drives.reports');
        Route::view('/donation-drive-show', 'organization.donation-drive-show')->name('drives.show');
        
        // --------------------
        // Donor Search
        // --------------------

        Route::get('/donors/search',[OrgDashboardController::class, 'searchDonors'])->name('donors.search');
    });


// ============================================================
// AUTH ROUTES
// ============================================================

require __DIR__.'/auth.php';