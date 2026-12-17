<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\EditionController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TitularController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Public site: server-rendered pages. Without the "web" group, so visitors and crawlers get no session or cookies.
Route::withoutMiddleware('web')->controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('kuponi', 'coupons')->name('coupons');
    Route::get('kuponi/{id}', 'coupon')->whereNumber('id')->name('coupon');
    Route::get('kuponi/{id}/iskoristi', 'redeem')->whereNumber('id')->name('redeem');
    Route::get('kuponi/{category}', 'coupons')->name('category');
    Route::get('partneri', 'partners')->name('partners');
    Route::get('partneri/{slug}', 'partner')->name('partner');
    Route::get('karta', 'map')->name('map');
    Route::get('o-projektu', 'about')->name('about');
    Route::get('izdanja', 'issues')->name('issues');
    Route::get('izdanja/{id}', 'issue')->whereNumber('id')->name('issue');
    Route::get('sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('robots.txt', 'robots');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:10,1');
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        // The editions list is the admin home page.
        Route::redirect('/', '/admin/editions')->name('dashboard');

        Route::resource('editions', EditionController::class);
        Route::post('editions/{edition}/activate', [EditionController::class, 'activate'])->name('editions.activate');
        Route::resource('editions.coupons', CouponController::class)->shallow()->except(['index', 'show']);

        Route::resource('titulars', TitularController::class)->except('show');
        Route::post('titulars/{titular}/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::resource('users', UserController::class)->only(['index', 'edit', 'update', 'destroy']);

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
