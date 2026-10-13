<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BloodRequestController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\DashboardController as UserDashboardController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\OrganizationRegisteredUserController;
use App\Http\Controllers\DonorRegisteredUserController;
use App\Http\Controllers\Organization\DashboardController as OrgDashboardController;
use App\Http\Controllers\Organization\RequestResponseController;
use App\Http\Controllers\DonationDriveController;
use App\Http\Controllers\DriveSignupController;
use App\Http\Controllers\DonorPageController;
use App\Http\Controllers\LandingPageController;


use Illuminate\Support\Facades\Route;


// ============================================================
// LANDING PAGES
// ============================================================

Route::get('/', [LandingPageController::class, 'home']);
Route::get('/about', [LandingPageController::class, 'about'])->name('about');
Route::get('/faq', fn () => view('landingPage.faq'))->name('faq');
Route::view('/terms', 'landingPage.terms')->name('terms');
Route::view('/privacy', 'landingPage.privacy')->name('privacy');
Route::get('/find-drive', [DonationDriveController::class, 'publicIndex'])->name('find-drive');


// ============================================================
// GENERAL DASHBOARD
// ============================================================

Route::get('/dashboard', [UserDashboardController::class, 'index'])
    ->middleware(['auth', 'member'])->name('dashboard');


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
    // Organizations
    // --------------------

    Route::resource('organizations', OrganizationController::class)->only(['show']);
    Route::post('/organizations/{organization}/resubmit', [OrganizationController::class, 'resubmit'])->name('organizations.resubmit');


    // --------------------
    // Donor Card (owner or admin)
    // --------------------

    Route::get('/donors/{donor}', [DonorRegisteredUserController::class, 'show'])->name('donors.show');
});


// ============================================================
// MEMBER ROUTES (donor and requester pages)
// Admin and organization accounts are sent to their own portal.
// ============================================================

Route::middleware(['auth', 'member'])->group(function () {

    // --------------------
    // Blood Requests
    // --------------------

    Route::resource('requests', BloodRequestController::class)->only(['index', 'create', 'store']);
    Route::post('/requests/{bloodRequest}/respond', [BloodRequestController::class, 'respond'])->name('requests.respond');
    Route::delete('/requests/{bloodRequest}/respond', [BloodRequestController::class, 'withdraw'])->name('requests.withdraw');



    // --------------------
    // User Interface Pages
    // --------------------

    Route::prefix('ui')->name('ui.')->group(function () {

        Route::get('/donation-history', [DonorPageController::class, 'history'])->name('donation-history');
        Route::get('/request-donation', [BloodRequestController::class, 'create'])->name('request-donation');
        Route::get('/my-requests', [BloodRequestController::class, 'myRequests'])->name('my-requests');
        Route::get('/profile', [DonorPageController::class, 'profile'])->name('profile');
        Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity-log');
        Route::get('/findDonationDrive', [DonationDriveController::class, 'index'])->name('findDonationDrive');
        Route::get('/donation-drives/{drive}', [DonationDriveController::class, 'show'])->name('donationDriveDetails');
        Route::post('/donation-drives/{drive}/signup', [DriveSignupController::class, 'store'])->name('drives.signup');
        Route::delete('/donation-drives/{drive}/signup', [DriveSignupController::class, 'destroy'])->name('drives.signup.cancel');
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

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/organizations', [OrganizationController::class, 'adminIndex'])->name('organizations.index');
        Route::get('/organizations/{organization}/document', [OrganizationController::class, 'adminDocument'])->name('organizations.document');
        Route::get('/donors', [DonorController::class, 'index'])->name('donors.index');
        Route::get('/donors/{donor}/document', [DonorController::class, 'document'])->name('donors.document');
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
// ORGANIZATION ROUTES
// ============================================================

Route::middleware(['auth', 'org.approved'])->prefix('organization')->name('organization.')->group(function () {

        // --------------------
        // Dashboard
        // --------------------

        Route::get('/dashboard', [OrgDashboardController::class, 'index'])->name('dashboard');

        // --------------------
        // Blood Requests
        // --------------------

        Route::get('/blood-requests',[OrgDashboardController::class, 'bloodRequests'])->name('requests.index');
        Route::get('/requests/{bloodRequest}', [OrgDashboardController::class, 'showRequest'])->name('requests.show');
        Route::get('/requests/{bloodRequest}/document', [OrgDashboardController::class, 'viewRequestDocument'])->name('requests.document');
        Route::post('/requests/{bloodRequest}/priority',[OrgDashboardController::class, 'confirmPriority'])->name('requests.priority');
        Route::post('/requests/{bloodRequest}/dispatch', [OrgDashboardController::class, 'dispatchRequest'])->name('requests.dispatch');
        Route::post('/requests/{bloodRequest}/expire', [OrgDashboardController::class, 'expireRequest'])->name('requests.expire');
        Route::post('/requests/{bloodRequest}/responses/{response}', [RequestResponseController::class, 'update'])->name('requests.responses.update');
        Route::post('/requests/{bloodRequest}/responses/{response}/donation', [RequestResponseController::class, 'storeDonation'])->name('requests.responses.donation');
        // --------------------
        // Blood Stock
        // --------------------

        Route::get('/blood-stock',[OrgDashboardController::class, 'stock'])->name('stock.index');
        Route::get('/blood-stock/movements', [OrgDashboardController::class, 'stockMovements'])->name('stock.movements');
        Route::post('/blood-stock/intake',[OrgDashboardController::class, 'recordIntake'])->name('stock.intake');
        Route::post('/blood-stock/dispatch',[OrgDashboardController::class, 'recordDispatch'])->name('stock.dispatch');
        Route::post('/blood-stock/units/{unit}/action',[OrgDashboardController::class, 'recordUnitAction'])->name('stock.unit-action');


        // --------------------
        // Donation Drives
        // --------------------

        Route::get('/donation-drive', [OrgDashboardController::class, 'driveIndex'])->name('drives.index');
        Route::get('/donation-drive/create', [OrgDashboardController::class, 'createDrive'])->name('drives.create');
        Route::post('/donation-drive',[OrgDashboardController::class, 'storeDrive'])->name('drives.store');
        Route::post('/donation-drive/{drive}/donations',[OrgDashboardController::class, 'logDonation'])->name('drives.log');
        Route::post('/donation-drive/{drive}/status', [OrgDashboardController::class, 'updateDriveStatus'])->name('drives.status');
        Route::delete('/donation-drive/{drive}', [OrgDashboardController::class, 'deleteDrive'])->name('drives.destroy');
        Route::delete('/donation-drive/{drive}/donations/{donation}', [OrgDashboardController::class, 'deleteDonation'])->name('drives.donations.destroy');

        // -------------------
        // Reports
        // -------------------

        Route::get('/drive-report', [OrgDashboardController::class, 'driveReports'])->name('drives.reports');
        Route::get('/donation-drive/{drive}', [OrgDashboardController::class, 'driveShow'])->name('drives.show');
        
        // --------------------
        // Donor Search
        // --------------------

        Route::get('/donors/search',[OrgDashboardController::class, 'searchDonors'])->name('donors.search');

        // --------------------
        // Audit Log
        // --------------------

        Route::get('/audit-log', [OrgDashboardController::class, 'auditLog'])->name('audit.index');

        // --------------------
        // Settings
        // --------------------

        Route::get('/settings', [OrgDashboardController::class, 'settingsEdit'])->name('settings.edit');
        Route::patch('/settings', [OrgDashboardController::class, 'settingsUpdate'])->name('settings.update');

    });


// ============================================================
// AUTH ROUTES
// ============================================================

require __DIR__.'/auth.php';