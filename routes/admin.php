<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminJobController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AdminProjectController;
use App\Http\Controllers\LandingAdController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\AdminUserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/jobs', [AdminJobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{job}', [AdminJobController::class, 'show'])->withTrashed()->name('jobs.show');
    Route::resource('users', AdminUserController::class);
    Route::get('/ads', [LandingAdController::class, 'index'])->name('ads.index');
    Route::post('/ads/{ad?}', [LandingAdController::class, 'save'])->name('ads.save');
    Route::delete('/ads/{ad}', [LandingAdController::class, 'destroy'])->name('ads.destroy');
    Route::get('/manage/{section}', [AdminController::class, 'index'])
        ->whereIn('section', ['applications', 'disputes', 'projects', 'moderation', 'reported-reviews', 'catalog', 'billing', 'marketplace-records'])->name('section');
    Route::post('/services/{service?}', [AdminController::class, 'service'])->name('services.save');
    Route::delete('/services/{service}', [AdminController::class, 'deleteService'])->name('services.destroy');
    Route::post('/plans/{plan?}', [AdminController::class, 'plan'])->name('plans.save');
    Route::delete('/plans/{plan}', [AdminController::class, 'deletePlan'])->name('plans.destroy');
    Route::post('/commission', [AdminController::class, 'fees'])->name('fees.save');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,support'])->group(function () {
    Route::get('/support', [SupportController::class, 'adminIndex'])->name('support.index');
    Route::get('/support/{ticket}', [TicketController::class, 'show'])->name('support.show');
    Route::get('/applications/{application}', [ApplicationController::class, 'review'])->name('applications.review');
    Route::get('/projects/{project}', [AdminProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/previews/{deliverable}', [AdminProjectController::class, 'preview'])->name('projects.preview');
    Route::get('/applications/{application}/document/{index}', [ApplicationController::class, 'document'])->middleware('signed')->name('applications.document');
    Route::post('/moderation/{case}', [ModerationController::class, 'decide'])->name('moderation.decide');
    Route::get('/operations/{section}', [AdminController::class, 'index'])
        ->whereIn('section', ['applications', 'disputes', 'reported-reviews'])->name('operations');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:support'])->group(function () {
    Route::post('/support/{ticket}/messages', [TicketController::class, 'message'])->middleware('throttle:30,1,admin.support.message')->name('support.message');
    Route::post('/applications/{application}', [ApplicationController::class, 'decide'])->name('applications.decide');
    Route::post('/applications/{application}/password-setup', [ApplicationController::class, 'resendPasswordSetup'])
        ->middleware('throttle:6,1,admin.applications.password-setup')->name('applications.password-setup');
    Route::post('/tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->name('tickets.resolve');
});
