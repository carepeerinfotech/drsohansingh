<?php

use App\Http\Controllers\Auth\AdminLoginController;
use Illuminate\Support\Facades\Route;

// The CMS serves the site: `/` and every URL no route here matches (config/cms.php routes.site).

Route::prefix('admin')->name('admin.')->group(function () {
    // `/admin` and `/admin/login` both show the login, as in grapes-ecom; signed-in admins go on to the panel.
    Route::middleware('guest')->group(function () {
        Route::get('/', [AdminLoginController::class, 'create'])->name('index');
        Route::get('login', [AdminLoginController::class, 'create'])->name('login');
        Route::post('login', [AdminLoginController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
    });

    Route::post('logout', [AdminLoginController::class, 'destroy'])->middleware('auth')->name('logout');
});
