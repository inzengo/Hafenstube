<?php

use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/menukaart', [SiteController::class, 'menu'])->name('menu');
Route::get('/kerstmenu', [SiteController::class, 'christmas'])->name('christmas');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('privacy');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('sitemap');

// Oude WordPress-adressen doorsturen, zodat bestaande Google-resultaten en links blijven werken
Route::permanentRedirect('/brasserie-hafenstube-kerstmenu', '/kerstmenu');
Route::permanentRedirect('/werken-bij-hafenstube', '/#contact');
Route::permanentRedirect('/cookiebeleid-eu', '/privacy');

Route::get('/reserveren/beschikbaarheid', [ReservationController::class, 'availability'])
    ->middleware('throttle:60,1')
    ->name('reservations.availability');

Route::post('/reserveren', [ReservationController::class, 'store'])
    ->middleware('throttle:5,10') // max 5 aanvragen per 10 minuten per IP
    ->name('reservations.store');

Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /admin\n\nSitemap: ".url('/sitemap.xml')."\n")
    ->header('Content-Type', 'text/plain'));
