<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BloodRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrganizationController;

//landingPage file
Route::get('/', function () {
    return view('landingPage.home');
});

Route::get('/about', function () {
    return view('landingPage.about');
})->name('about');

Route::get('/faq', function () {
    return view('landingPage.faq');
})->name('faq');


Route::get('/dashboard', function () {
    return view('ui.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('requests', BloodRequestController::class);
    Route::resource('organizations', OrganizationController::class)->only(['create', 'store', 'show']);
    Route::post('/organizations/{organization}/approve', [OrganizationController::class, 'approve'])->name('organizations.approve');
    Route::post('/organizations/{organization}/reject', [OrganizationController::class, 'reject'])->name('organizations.reject');
    Route::get('/admin/organizations', [OrganizationController::class, 'adminIndex'])->name('organizations.admin-index');

    Route::prefix('ui')->name('ui.')->group(function () {
        Route::view('/dashboard', 'ui.dashboard')->name('dashboard');
        Route::view('/donation-history', 'ui.donation-history')->name('donation-history');
        Route::view('/request-donation', 'ui.request-donation')->name('request-donation');
        Route::view('/my-requests', 'ui.my-requests')->name('my-requests');
        Route::view('/profile', 'ui.profile')->name('profile');
        Route::view('/activity-log', 'ui.activity-log')->name('activity-log');
        Route::view('/findDonationDrive', 'ui.findDonationDrive')->name('findDonationDrive');
        Route::view('/donationDriveDetails', 'ui.donationDriveDetails')->name('donationDriveDetails');
        Route::view('/requestForm', 'ui.donationDriveDetails')->name('requestForm');
    
    });

});

require __DIR__.'/auth.php';