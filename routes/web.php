<?php

use App\Http\Controllers\Customer\AccountController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketplace
|--------------------------------------------------------------------------
| Home, Find and Become-a-stylist are placeholders until slices 3 and 8.
*/
Route::view('/', 'pages.home')->name('home');
Route::view('/stylists', 'pages.placeholder', ['title' => 'Find your stylist', 'eyebrow' => 'Find a stylist'])->name('stylists.index');
Route::view('/become-a-stylist', 'pages.placeholder', ['title' => 'Become a Visions stylist', 'eyebrow' => 'Become a provider'])->name('become');

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
});

/*
|--------------------------------------------------------------------------
| Stylist dashboard (/studio)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:stylist'])->prefix('studio')->name('studio.')->group(function () {
    Route::view('/', 'studio.overview')->name('overview');
});

/*
|--------------------------------------------------------------------------
| Platform admin (/admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.overview')->name('overview');
});

require __DIR__.'/auth.php';
