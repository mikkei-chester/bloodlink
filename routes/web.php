<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BloodRequestController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\OrganizationRegisteredUserController;
use App\Http\Controllers\Organization\DashboardController as OrgDashboardController;
use App\Http\Controllers\DonorRegisteredUserController;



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

    Route::get('/become-donor', [DonorRegisteredUserController::class, 'create'])->name('donors.create');
    Route::post('/become-donor', [DonorRegisteredUserController::class, 'store'])->name('donors.store');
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

    // Organization actions
    // Route::get('auth/registerOrganization', [OrganizationRegisteredUserController::class, 'create'])->name('auth.registerOrganization');
    // Route::post('auth/registerOrganization', [OrganizationRegisteredUserController::class, 'store']);
});

// --- PUBLIC org reg ---
Route::get('auth/registerOrganization', [OrganizationRegisteredUserController::class, 'create'])->name('auth.registerOrganization');
Route::post('auth/registerOrganization', [OrganizationRegisteredUserController::class, 'store']);


// --- PUBLIC donor reg ---
// Route::get('/register/donor', [DonorRegisteredUserController::class, 'create'])->name('register.donor');
// Route::post('/register/donor', [DonorRegisteredUserController::class, 'store']);

Route::get('/donors/{donor}', function (\App\Models\DonorProfile $donor) {
    return view('donors.show', compact('donor'));
})->name('donors.show');

    
Route::middleware('auth')->prefix('organization')->name('organization.')->group(function () {
    Route::get('/dashboard', [OrgDashboardController::class, 'index'])->name('dashboard');
    Route::post('/requests/{bloodRequest}/priority', [OrgDashboardController::class, 'confirmPriority'])->name('requests.priority');
    Route::post('/stock', [OrgDashboardController::class, 'updateStock'])->name('stock.update');
    Route::post('/drives', [OrgDashboardController::class, 'storeDrive'])->name('drives.store');
    Route::post('/drives/{drive}/donations', [OrgDashboardController::class, 'logDonation'])->name('drives.log');
    Route::get('/donors/search', [OrgDashboardController::class, 'searchDonors'])->name('donors.search');
});

require __DIR__.'/auth.php';