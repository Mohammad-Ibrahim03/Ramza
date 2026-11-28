<?php

use App\Http\Controllers\Api\ProjectIndexController;
use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AdminMarketplaceController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\StripeCheckoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:api-token');
Route::post('/stripe/webhook', [StripeCheckoutController::class, 'webhook'])->name('stripe.webhook');

Route::middleware(['auth:sanctum', 'role', 'throttle:api-read', CheckAbilities::class.':ramza:read'])->group(function () {
    Route::get('/me', fn (Request $request) => ['data' => $request->user()->only(['id', 'full_name', 'email', 'role', 'country'])]);
    Route::delete('/tokens/current', [TokenController::class, 'destroy']);
    Route::get('/projects', ProjectIndexController::class)->middleware('role:client,freelancer');
});

Route::prefix('admin')->name('api.admin.')->middleware([EnsureFrontendRequestsAreStateful::class, 'auth:sanctum', 'role:admin', 'throttle:api-read', CheckAbilities::class.':ramza:admin'])
    ->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('services', ServiceController::class);
        Route::get('/dashboard', [AdminMarketplaceController::class, 'dashboard'])->name('dashboard');
        Route::get('/freelancers', [AdminMarketplaceController::class, 'freelancers'])->name('freelancers.index');
        Route::get('/freelancers/{profile}', [AdminMarketplaceController::class, 'freelancer'])->whereUuid('profile')->name('freelancers.show');
        Route::get('/projects', [AdminMarketplaceController::class, 'projects'])->name('projects.index');
        Route::get('/projects/{project}', [AdminMarketplaceController::class, 'project'])->whereUuid('project')->name('projects.show');
        Route::get('/invoices', [AdminMarketplaceController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [AdminMarketplaceController::class, 'invoice'])->whereUuid('invoice')->name('invoices.show');
        Route::get('/deliverables', [AdminMarketplaceController::class, 'deliverables'])->name('deliverables.index');
        Route::get('/deliverables/{deliverable}', [AdminMarketplaceController::class, 'deliverable'])->whereUuid('deliverable')->name('deliverables.show');
        Route::get('/projects/{project}/previews/{deliverable}', [\App\Http\Controllers\AdminProjectController::class, 'preview'])
            ->whereUuid(['project', 'deliverable'])->name('projects.preview');
    });
