<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProfileAvatarController;
use App\Http\Controllers\Account\SignInHistoryController;
use App\Http\Controllers\Admin\InsightsController as AdminInsightsController;
use App\Http\Controllers\Admin\SignInController as AdminSignInController;
use App\Http\Controllers\Organization\InsightsController as OrgInsightsController;
use App\Http\Controllers\Organization\SignInController as OrgSignInController;
use App\Http\Controllers\Member\BloodRequestController;
use App\Http\Controllers\Organization\ApplicationController as OrgApplicationController;
use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\Admin\RequestController as AdminRequestController;
use App\Http\Controllers\Admin\DriveController as AdminDriveController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Organization\NotificationController as OrgNotificationController;
use App\Http\Controllers\Auth\OrganizationRegisteredUserController;
use App\Http\Controllers\Member\DonorCardController;
use App\Http\Controllers\Organization\DashboardController as OrgDashboardController;
use App\Http\Controllers\Organization\BloodRequestController as OrgRequestController;
use App\Http\Controllers\Organization\StockController as OrgStockController;
use App\Http\Controllers\Organization\TraceController as OrgTraceController;
use App\Http\Controllers\Organization\DriveController as OrgDriveController;
use App\Http\Controllers\Organization\DonorSearchController as OrgDonorSearchController;
use App\Http\Controllers\Organization\ActivityLogController as OrgActivityLogController;
use App\Http\Controllers\Organization\SettingsController as OrgSettingsController;
use App\Http\Controllers\Organization\StaffController as OrgStaffController;
use App\Http\Controllers\Organization\CheckInController;
use App\Http\Controllers\Organization\ExportController as OrgExportController;
use App\Http\Controllers\Admin\ExportController as AdminExportController;
use App\Http\Controllers\Organization\DonorCallController;
use App\Http\Controllers\Organization\RequestResponseController;
use App\Http\Controllers\Member\DonationDriveController;
use App\Http\Controllers\Member\DriveSignupController;
use App\Http\Controllers\Member\DonorPageController;
use App\Http\Controllers\Site\LandingPageController;
use App\Http\Controllers\Site\StartController;


use Illuminate\Support\Facades\Route;


// ============================================================
// LANDING PAGES
// ============================================================

Route::get('/', [LandingPageController::class, 'home']);
Route::get('/about', [LandingPageController::class, 'about'])->name('about');
Route::get('/faq', fn () => view('site.faq'))->name('faq');
Route::view('/terms', 'site.terms')->name('terms');
Route::view('/privacy', 'site.privacy')->name('privacy');
Route::get('/find-drive', [DonationDriveController::class, 'publicIndex'])->name('find-drive');

// The installed app (public/manifest.webmanifest) opens here and is sent to the right portal.
Route::get('/start', StartController::class)->name('start');

// Saved by the service worker (public/sw.js) and shown when a page cannot load.
Route::view('/offline', 'site.offline')->name('offline');

// A member's check-in QR, drawn from the code saved on the phone (partials.checkin-qr). The page holds no
// personal data, so the service worker saves it too and it opens with no connection.
Route::view('/my-check-in', 'site.my-checkin')->name('my-checkin');

// Get the app: the link to share, a QR code and the install steps for each device.
Route::view('/app', 'site.app')->name('app');


// ============================================================
// GENERAL DASHBOARD
// ============================================================

Route::get('/dashboard', [MemberDashboardController::class, 'index'])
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
    Route::patch('/profile/appearance', [ProfileController::class, 'updateAppearance'])->middleware('throttle:20,1')->name('profile.appearance.update');
    Route::patch('/profile/notifications', [ProfileController::class, 'updateNotifications'])->middleware('throttle:20,1')->name('profile.notifications.update');
    Route::get('/profile/sign-ins', [SignInHistoryController::class, 'index'])->name('profile.sign-ins');

    // Profile picture: a private file, served only to the owner, organizations and admins.
    Route::post('/profile/avatar', [ProfileAvatarController::class, 'update'])->middleware('throttle:10,1')->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileAvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::get('/avatars/{user}', [ProfileAvatarController::class, 'show'])->name('avatars.show');


    // --------------------
    // Organizations
    // --------------------

    Route::resource('organizations', OrgApplicationController::class)->only(['show']);
    Route::post('/organizations/{organization}/resubmit', [OrgApplicationController::class, 'resubmit'])->middleware('throttle:10,1')->name('organizations.resubmit');


    // --------------------
    // Donor Card (owner or admin)
    // --------------------

    Route::get('/donors/{donor}', [DonorCardController::class, 'show'])->name('donors.show');
        Route::post('/donors/{donor}/availability', [DonorCardController::class, 'availability'])->middleware('throttle:10,1')->name('donors.availability');
});


// ============================================================
// MEMBER ROUTES (donor and requester pages)
// Admin and organization accounts are sent to their own portal.
// ============================================================

Route::middleware(['auth', 'member'])->group(function () {

    // --------------------
    // Blood Requests
    // --------------------

    // Other people's open requests a donor can help with
    Route::get('/open-requests', [BloodRequestController::class, 'index'])->name('requests.index');
    Route::post('/open-requests/{bloodRequest}/respond', [BloodRequestController::class, 'respond'])->middleware(['verified', 'throttle:30,1'])->name('requests.respond');
    Route::delete('/open-requests/{bloodRequest}/respond', [BloodRequestController::class, 'withdraw'])->name('requests.withdraw');

    // The member's own requests. Posting one, offering to help, signing up for a drive and submitting a
    // donor card need a confirmed email ('verified' sends others to the "confirm your email" page).
    Route::get('/request-blood', [BloodRequestController::class, 'create'])->middleware('verified')->name('ui.request-donation');
    Route::get('/my-requests', [BloodRequestController::class, 'myRequests'])->name('ui.my-requests');
    // Limited so one account cannot flood blood banks with requests.
    Route::post('/my-requests', [BloodRequestController::class, 'store'])->middleware(['verified', 'throttle:10,1'])->name('requests.store');



    // --------------------
    // Member Pages (route names keep their historical `ui.` prefix)
    // --------------------

    Route::name('ui.')->group(function () {

        Route::get('/drives', [DonationDriveController::class, 'index'])->name('findDonationDrive');
        Route::get('/drives/{drive}', [DonationDriveController::class, 'show'])->name('donationDriveDetails');
        Route::post('/drives/{drive}/signup', [DriveSignupController::class, 'store'])->middleware(['verified', 'throttle:30,1'])->name('drives.signup');
        Route::delete('/drives/{drive}/signup', [DriveSignupController::class, 'destroy'])->name('drives.signup.cancel');
        Route::get('/drives/{drive}/calendar.ics', [DonationDriveController::class, 'calendar'])->name('drives.calendar');
        Route::get('/donation-history', [DonorPageController::class, 'history'])->name('donation-history');
        Route::get('/donation-history/{kind}/{id}/certificate', [DonorPageController::class, 'certificate'])
            ->whereIn('kind', ['drive', 'request'])->whereNumber('id')->name('donation-certificate');
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity-log');
        Route::get('/my-profile', [DonorPageController::class, 'profile'])->name('profile');
    });


    // --------------------
    // Become a Donor
    // --------------------

    Route::get('/become-donor', [DonorCardController::class, 'create'])->middleware('verified')->name('donors.create');
    Route::post('/become-donor', [DonorCardController::class, 'store'])->middleware(['verified', 'throttle:10,1'])->name('donors.store');
});


// ============================================================
// ADMIN ROUTES
// ============================================================

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

        // --------------------
        // Admin Pages
        // --------------------

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/organizations', [AdminOrganizationController::class, 'adminIndex'])->name('organizations.index');
        Route::get('/organizations/{organization}/document', [AdminOrganizationController::class, 'adminDocument'])->name('organizations.document');
        Route::get('/requests', [AdminRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{bloodRequest}', [AdminRequestController::class, 'show'])->name('requests.show');
        Route::get('/drives', [AdminDriveController::class, 'index'])->name('drives.index');
        Route::get('/drives/{drive}', [AdminDriveController::class, 'show'])->name('drives.show');
        Route::get('/donors', [DonorController::class, 'index'])->name('donors.index');
        Route::get('/donors/{donor}/document', [DonorController::class, 'document'])->name('donors.document');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/sign-ins', [AdminSignInController::class, 'index'])->name('sign-ins.index');
        Route::get('/insights', [AdminInsightsController::class, 'index'])->name('insights.index');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/exports/organizations.csv', [AdminExportController::class, 'organizations'])->middleware('throttle:10,1')->name('exports.organizations');
        Route::get('/exports/requests.csv', [AdminExportController::class, 'requests'])->middleware('throttle:10,1')->name('exports.requests');

        // --------------------
        // Organization Actions
        // --------------------

        Route::post('organizations/{organization}/approve',[AdminOrganizationController::class, 'approve'])->name('organizations.approve');

        Route::post('organizations/{organization}/reject',[AdminOrganizationController::class, 'reject'])->name('organizations.reject');

        Route::post('organizations/{organization}/suspend', [AdminOrganizationController::class, 'suspend'])->middleware('throttle:20,1')->name('organizations.suspend');

        Route::post('organizations/{organization}/reinstate', [AdminOrganizationController::class, 'reinstate'])->middleware('throttle:20,1')->name('organizations.reinstate');


        // --------------------
        // Donor Actions
        // --------------------

        Route::post('donors/{donor}/approve',[DonorController::class, 'approve'])->name('donors.approve');

        Route::post('donors/{donor}/reject',[DonorController::class, 'reject'])->name('donors.reject');


        // --------------------
        // User Actions
        // --------------------

        Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->middleware('throttle:20,1')->name('users.suspend');
        Route::post('users/{user}/reinstate', [UserController::class, 'reinstate'])->middleware('throttle:20,1')->name('users.reinstate');
        Route::patch('users/{user}/role',[UserController::class, 'changeRole'])->name('users.role');
        Route::delete('users/{user}',[UserController::class, 'destroy'])->name('users.destroy');
    });


// ============================================================
// PUBLIC ORGANIZATION REGISTRATION
// ============================================================

Route::get('/register/organization', [OrganizationRegisteredUserController::class, 'create'])->name('auth.registerOrganization');
Route::post('/register/organization', [OrganizationRegisteredUserController::class, 'store'])->middleware('throttle:10,1');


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

        Route::get('/requests',[OrgRequestController::class, 'bloodRequests'])->name('requests.index');
        // Before {bloodRequest}, so "search" is not read as a request number.
        Route::get('/requests/search', [OrgRequestController::class, 'search'])->middleware('throttle:60,1')->name('requests.search');
        Route::get('/requests/{bloodRequest}', [OrgRequestController::class, 'showRequest'])->name('requests.show');
        Route::get('/requests/{bloodRequest}/document', [OrgRequestController::class, 'viewRequestDocument'])->name('requests.document');
        Route::post('/requests/{bloodRequest}/priority',[OrgRequestController::class, 'confirmPriority'])->name('requests.priority');
        Route::post('/requests/{bloodRequest}/dispatch', [OrgRequestController::class, 'dispatchRequest'])->name('requests.dispatch');
        Route::post('/requests/{bloodRequest}/expire', [OrgRequestController::class, 'expireRequest'])->name('requests.expire');
        Route::post('/requests/{bloodRequest}/responses/{response}', [RequestResponseController::class, 'update'])->name('requests.responses.update');
        Route::post('/requests/{bloodRequest}/responses/{response}/donation', [RequestResponseController::class, 'storeDonation'])->name('requests.responses.donation');
        // --------------------
        // Blood Stock
        // --------------------

        Route::get('/stock',[OrgStockController::class, 'stock'])->name('stock.index');
        Route::get('/stock/movements', [OrgStockController::class, 'stockMovements'])->name('stock.movements');
        Route::get('/exports/requests.csv', [OrgExportController::class, 'requests'])->middleware('throttle:10,1')->name('exports.requests');
        Route::get('/exports/stock-movements.csv', [OrgExportController::class, 'movements'])->middleware('throttle:10,1')->name('exports.movements');
        Route::get('/exports/drives/{drive}.csv', [OrgExportController::class, 'drive'])->middleware('throttle:10,1')->name('exports.drive');
        Route::post('/stock/intake',[OrgStockController::class, 'recordIntake'])->name('stock.intake');
        Route::get('/check-in/{code?}', [CheckInController::class, 'show'])->middleware('throttle:60,1')->name('checkin');
        Route::post('/stock/call-donors', [DonorCallController::class, 'store'])->middleware('throttle:10,1')->name('stock.call-donors');
        Route::post('/stock/dispatch',[OrgStockController::class, 'recordDispatch'])->name('stock.dispatch');
        Route::post('/stock/units/{unit}/action',[OrgStockController::class, 'recordUnitAction'])->name('stock.unit-action');
        Route::get('/stock/facilities', [OrgStockController::class, 'searchFacilities'])->middleware('throttle:60,1')->name('facilities.search');
        Route::get('/stock/trace', [OrgTraceController::class, 'index'])->middleware('throttle:60,1')->name('stock.trace');
        Route::get('/stock/count', [OrgStockController::class, 'count'])->name('stock.count');
        Route::post('/stock/count', [OrgStockController::class, 'correctCount'])->middleware('throttle:30,1')->name('stock.count.correct');
        Route::post('/stock/count/counter', [OrgStockController::class, 'fixCounter'])->middleware('throttle:10,1')->name('stock.count.counter');


        // --------------------
        // Donation Drives
        // --------------------

        Route::get('/drives', [OrgDriveController::class, 'driveIndex'])->name('drives.index');
        Route::get('/drives/create', [OrgDriveController::class, 'createDrive'])->name('drives.create');
        Route::post('/drives',[OrgDriveController::class, 'storeDrive'])->name('drives.store');
        Route::post('/drives/{drive}/donations',[OrgDriveController::class, 'logDonation'])->name('drives.log');
        Route::post('/drives/{drive}/status', [OrgDriveController::class, 'updateDriveStatus'])->name('drives.status');
        Route::patch('/drives/{drive}/details', [OrgDriveController::class, 'updateDetails'])->middleware('throttle:30,1')->name('drives.details');
        Route::delete('/drives/{drive}', [OrgDriveController::class, 'deleteDrive'])->name('drives.destroy');
        Route::delete('/drives/{drive}/donations/{donation}', [OrgDriveController::class, 'deleteDonation'])->name('drives.donations.destroy');

        // -------------------
        // Reports
        // -------------------

        Route::get('/reports', [OrgDriveController::class, 'driveReports'])->name('drives.reports');
        Route::get('/drives/{drive}', [OrgDriveController::class, 'driveShow'])->name('drives.show');
        
        // --------------------
        // Donor Search
        // --------------------

        // Returns members' names and emails, so it is limited.
        Route::get('/donors/search',[OrgDonorSearchController::class, 'searchDonors'])->middleware('throttle:60,1')->name('donors.search');

        // --------------------
        // Audit Log
        // --------------------

        Route::get('/activity', [OrgActivityLogController::class, 'auditLog'])->name('audit.index');
        Route::get('/sign-ins', [OrgSignInController::class, 'index'])->name('sign-ins.index');
        Route::get('/insights', [OrgInsightsController::class, 'index'])->name('insights.index');
        Route::get('/notifications', [OrgNotificationController::class, 'index'])->name('notifications.index');

        // --------------------
        // Settings
        // --------------------

        Route::get('/settings', [OrgSettingsController::class, 'settingsEdit'])->name('settings.edit');
        Route::patch('/settings', [OrgSettingsController::class, 'settingsUpdate'])->name('settings.update');
        Route::get('/staff', [OrgStaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [OrgStaffController::class, 'store'])->middleware('throttle:10,1')->name('staff.store');
        Route::patch('/staff/{staff}', [OrgStaffController::class, 'update'])->middleware('throttle:20,1')->name('staff.update');
        Route::delete('/staff/{staff}', [OrgStaffController::class, 'destroy'])->middleware('throttle:20,1')->name('staff.destroy');
        Route::post('/staff/{staff}/restore', [OrgStaffController::class, 'restore'])->middleware('throttle:20,1')->name('staff.restore');
        Route::post('/staff/{staff}/resend', [OrgStaffController::class, 'resend'])->middleware('throttle:6,1')->name('staff.resend');

    });


// ============================================================
// OLD ADDRESSES
// Pages that moved on 2026-10-14. Bookmarks and old links are sent on to the new address.
// ============================================================

foreach ([
    '/ui/findDonationDrive' => '/drives',
    '/ui/donation-drives/{drive}' => '/drives/{drive}',
    '/ui/request-donation' => '/request-blood',
    '/ui/my-requests' => '/my-requests',
    '/ui/donation-history' => '/donation-history',
    '/ui/activity-log' => '/activity',
    '/ui/profile' => '/my-profile',
    '/requests' => '/open-requests',
    '/requests/create' => '/request-blood',
    '/auth/registerOrganization' => '/register/organization',
    '/organization/blood-requests' => '/organization/requests',
    '/organization/blood-stock' => '/organization/stock',
    '/organization/blood-stock/movements' => '/organization/stock/movements',
    '/organization/donation-drive' => '/organization/drives',
    '/organization/donation-drive/create' => '/organization/drives/create',
    '/organization/donation-drive/{drive}' => '/organization/drives/{drive}',
    '/organization/drive-report' => '/organization/reports',
    '/organization/audit-log' => '/organization/activity',
] as $old => $new) {
    Route::permanentRedirect($old, $new);
}


// ============================================================
// AUTH ROUTES
// ============================================================

require __DIR__.'/auth.php';