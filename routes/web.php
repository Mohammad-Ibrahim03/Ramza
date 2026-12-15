<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\TalentController;
use App\Http\Controllers\LandingAdController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth-write')->group(function () {
    Auth::routes();
});

Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nSitemap: ".route('sitemap')."\n")
    ->header('Content-Type', 'text/plain; charset=UTF-8'));

Route::get('/', [TalentController::class, 'home'])->middleware('throttle:90,1,landing')->name('landing');
Route::view('/about', 'marketplace.about')->name('about');
Route::get('/ads/{ad}/image', [LandingAdController::class, 'image'])->name('ads.image');
Route::post('/ads/{ad}/impression', [LandingAdController::class, 'impression'])->middleware('throttle:60,1,ads.impression')->name('ads.impression');
Route::get('/ads/{ad}/visit', [LandingAdController::class, 'visit'])->middleware('throttle:60,1,ads.visit')->name('ads.visit');
Route::view('/terms', 'marketplace.terms')->name('terms');
Route::get('/talent', [TalentController::class, 'index'])->middleware('throttle:30,1,talent.index')->name('talent.index');
Route::get('/talent/{id}/reviews', [TalentController::class, 'reviews'])->middleware('throttle:60,1,talent.reviews')->name('talent.reviews');
Route::get('/@{slug}', [TalentController::class, 'bySlug'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1,talent.show')->name('talent.short');
Route::get('/talent/{id}', [TalentController::class, 'show'])->middleware('throttle:60,1,talent.show')->name('talent.show');
Route::get('/join', [ApplicationController::class, 'create'])->name('applications.create');
Route::post('/join', [ApplicationController::class, 'store'])->middleware('throttle:6,1,applications.store')->name('applications.store');
Route::get('/applications/{application}', [ApplicationController::class, 'show'])->middleware('signed')->name('applications.show');
Route::post('/analytics', [AnalyticsController::class, 'store'])->middleware('throttle:60,1,analytics.store')->name('analytics.store');

require __DIR__.'/marketplace.php';
require __DIR__.'/admin.php';
