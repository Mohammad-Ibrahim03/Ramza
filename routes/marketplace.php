<?php

use App\Http\Controllers\AccountDataController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ReviewReportController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobBoardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PortfolioMediaController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectCalendarController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/landing/reels/{reel}', [PortfolioMediaController::class, 'landingReel'])
    ->where('reel', '[a-z-]+')->name('landing.reel');
Route::get('/portfolio/blocks/{block}/{side?}', [\App\Http\Controllers\PortfolioBlockController::class, 'show'])
    ->whereUuid('block')->whereIn('side',['main','after'])->middleware('throttle:240,1,portfolio.blocks')->name('blocks.show');
Route::get('/portfolio/covers/{item}', [PortfolioMediaController::class, 'cover'])->whereUuid('item')->middleware('throttle:120,1,portfolio.cover')->name('portfolio.cover');
Route::get('/portfolio/media/{item}', [PortfolioMediaController::class, 'show'])->middleware('throttle:60,1,portfolio.media')->name('portfolio.media');
Route::get('/portfolio/reels/{item}', [PortfolioMediaController::class, 'reel'])->whereUuid('item')
    ->middleware('throttle:60,1,portfolio.reel')->name('portfolio.reel');
Route::get('/members/@{slug}', [\App\Http\Controllers\MemberController::class, 'named'])->where('slug','[a-z0-9-]+')->middleware('throttle:60,1,member.view')->name('members.named');
Route::get('/members/@{slug}/{image}', [\App\Http\Controllers\MemberController::class, 'image'])->whereIn('image',['avatar','cover'])->middleware('throttle:120,1,member.images')->name('members.image');
Route::get('/accounts/{user}/avatar', [AccountController::class, 'avatar'])->middleware('throttle:120,1,account.avatar')->name('account.avatar');
Route::get('/accounts/{user}/portfolio-cover', [AccountController::class, 'cover'])->middleware('throttle:120,1,account.portfolio-cover')->name('account.portfolio-cover');
Route::get('/portfolio/{profile}/cv', [PortfolioController::class, 'cv'])->middleware('throttle:20,1,portfolio.cv')->name('portfolio.cv');
Route::get('/home', [DashboardController::class, 'index'])->middleware(['auth', 'role'])->name('home');

Route::middleware(['auth', 'role:client,freelancer'])->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'message'])->middleware('throttle:30,1,conversations.message')->name('conversations.message');
    Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'updates'])->middleware('throttle:30,1,conversations.updates')->name('conversations.updates');
    Route::get('/conversations/{conversation}/messages/{message}/image', [ConversationController::class, 'image'])->middleware('throttle:90,1,conversations.image')->name('conversations.image');
    Route::post('/conversations/{conversation}/start-request', [ConversationController::class, 'startRequest'])
        ->middleware(['role:freelancer', 'throttle:6,1'])->name('conversations.start-request');
    Route::get('/conversations/{conversation}/brief', [ConversationController::class, 'brief'])->middleware('throttle:12,1,conversations.brief')->name('conversations.brief');
    Route::get('/proposals/{proposal}', [ProposalController::class, 'show'])->name('proposals.show');
    Route::get('/proposals/{proposal}/proposal.pdf', [ProposalController::class, 'download'])
        ->middleware('throttle:8,1,proposals.pdf')->name('proposals.pdf');
    Route::get('/proposals/{proposal}/invoice.pdf', [ProposalController::class, 'download'])->defaults('document', 'invoice')
        ->middleware('throttle:8,1,invoices.pdf')->name('invoices.pdf');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/proof', [\App\Http\Controllers\ProjectProofController::class, 'store'])
        ->middleware('throttle:16,1,projects.proof.store')->name('projects.proof.store');
    Route::delete('/projects/{project}/proof/{proof}', [\App\Http\Controllers\ProjectProofController::class, 'destroy'])
        ->middleware('throttle:20,1,projects.proof.destroy')->name('projects.proof.destroy');
    Route::get('/projects/{project}/proof', [\App\Http\Controllers\ProjectProofController::class, 'show'])
        ->middleware(['signed','throttle:180,1,projects.proof'])->name('projects.proof');
    Route::get('/projects/{project}/files/{deliverable}', [ProjectController::class, 'download'])->middleware(['signed', 'throttle:20,1,projects.download'])->name('projects.download');
    Route::get('/projects/{project}/preview/{deliverable}', [ProjectController::class, 'preview'])->middleware(['signed', 'throttle:40,1,projects.preview'])->name('projects.preview');
    Route::post('/projects/{project}/cancel', [ProjectController::class, 'cancel'])->name('projects.cancel');
    Route::post('/projects/{project}/review', [ProjectController::class, 'review'])->name('projects.review');
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/{plan}', [SubscriptionController::class, 'store'])->middleware('throttle:10,1,subscriptions.store')->name('subscriptions.store');
    Route::post('/subscriptions/{plan}/upgrade', [SubscriptionController::class, 'quote'])->middleware('throttle:10,1,subscriptions.quote')->name('subscriptions.quote');
    Route::get('/subscriptions/{plan}/upgrade', [SubscriptionController::class, 'review'])->name('subscriptions.review');
    Route::delete('/subscriptions/current', [SubscriptionController::class, 'cancel'])->middleware('throttle:5,1,subscriptions.cancel')->name('subscriptions.cancel');
    Route::get('/checkout/stripe/return', [\App\Http\Controllers\StripeCheckoutController::class, 'returned'])
        ->middleware('throttle:20,1,stripe.return')->name('stripe.return');
    Route::get('/checkout/stripe', [\App\Http\Controllers\StripeCheckoutController::class, 'show'])
        ->middleware('throttle:20,1,stripe.checkout')->name('stripe.checkout');
    Route::post('/projects/{project}/dispute', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/jobs', [JobBoardController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{job}', [JobBoardController::class, 'show'])->name('jobs.show');
});

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::post('/talent/review-brief', \App\Http\Controllers\BriefReviewController::class)
        ->middleware('throttle:8,1,talent.review-brief')->name('talent.review-brief');
    Route::post('/conversations/with/{freelancer}', [ConversationController::class, 'store'])->middleware('throttle:20,1,conversations.store')->name('conversations.store');
    Route::post('/proposals/{proposal}/approve', [ProposalController::class, 'approve'])->name('proposals.approve');
    Route::get('/projects/{project}/delivery-review', [ProjectController::class, 'reviewDelivery'])
        ->name('projects.delivery-review');
    Route::post('/projects/{project}/delivery-review', [ProjectController::class, 'reviewDelivery'])
        ->middleware('throttle:3,1,projects.delivery-review')->name('projects.delivery-review.analyze');
    Route::post('/projects/{project}/pay', [ProjectController::class, 'pay'])->middleware('throttle:10,1,projects.pay')->name('projects.pay');
    Route::post('/projects/{project}/complete', [ProjectController::class, 'complete'])->name('projects.complete');
    Route::post('/projects/{project}/tip', [ProjectController::class, 'tip'])->middleware('throttle:6,1,projects.tip')->name('projects.tip');
    Route::post('/jobs', [JobBoardController::class, 'store'])->name('jobs.store');
    Route::patch('/jobs/{job}', [JobBoardController::class, 'update'])->name('jobs.update');
    Route::delete('/jobs/{job}', [JobBoardController::class, 'destroy'])->name('jobs.destroy');
    Route::post('/jobs/{job}/cv-export', [JobBoardController::class, 'exportCvs'])->middleware('throttle:3,1,cv-export')->name('jobs.export-cvs');
    Route::post('/jobs/{job}/applicant-review', [JobBoardController::class, 'compare'])->middleware('throttle:3,1,applicant-review')->name('jobs.compare');
    Route::get('/jobs/{job}/applications/{application}/cv', [JobBoardController::class, 'download'])->middleware('signed')->name('jobs.download');
});

Route::middleware(['auth', 'role:freelancer'])->group(function () {
    Route::get('/workspace/pulse', \App\Http\Controllers\ProjectPulseController::class)
        ->middleware('throttle:30,1,workspace.pulse')->name('workspace.pulse');
    Route::post('/workspace/pulse/intent', \App\Http\Controllers\ProjectPulseIntentController::class)
        ->middleware('throttle:5,1,workspace.pulse.intent')->name('workspace.pulse.intent');
    Route::patch('/account/profile-link', [AccountController::class, 'profileLink'])->middleware('throttle:8,1,account.profile-link')->name('account.profile-link');
    Route::controller(\App\Http\Controllers\CvLabController::class)->middleware(\App\Http\Middleware\PaidCvLab::class)->prefix('workspace/cv-lab')->name('cv-lab.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/read', 'read')->middleware('throttle:5,1,cv.read')->name('read');
        Route::post('/download/{format}', 'download')->whereIn('format',['docx','pdf'])->middleware('throttle:10,1,cv.download')->name('download');
        Route::post('/adopt', 'adopt')->middleware('throttle:3,1,cv.adopt')->name('adopt');
    });
    Route::get('/workspace/calendar', [ProjectCalendarController::class, 'index'])->name('calendar.index');
    Route::get('/workspace/projects', [DashboardController::class, 'projects'])->name('workspace.projects');
    Route::patch('/workspace/calendar/{project}/checklist/{item}', [ProjectCalendarController::class, 'update'])
        ->whereUuid('project')->whereNumber('item')->middleware('throttle:30,1,calendar.checklist')->name('calendar.checklist');
    Route::post('/conversations/{conversation}/proposals', [ProposalController::class, 'store'])->name('proposals.store');
    Route::get('/projects/{project}/delivery-status', [ProjectController::class, 'deliveryStatus'])->name('projects.delivery-status');
    Route::post('/projects/{project}/deliver', [ProjectController::class, 'deliver'])->middleware('throttle:10,1,projects.deliver')->name('projects.deliver');
    Route::controller(\App\Http\Controllers\PortfolioBlockController::class)->prefix('/my-work/items/{item}/sections')->group(function () {
        Route::get('/', 'edit')->name('blocks.edit');
        Route::post('/', 'store')->middleware('throttle:20,1,blocks.add')->name('blocks.store');
        Route::patch('/', 'arrange')->middleware('throttle:30,1,blocks.sort')->name('blocks.arrange');
    });
    Route::get('/my-work', [PortfolioController::class, 'edit'])->name('portfolio.edit');
    Route::get('/my-work/add', [PortfolioController::class, 'create'])->name('portfolio.create');
    Route::patch('/my-work', [PortfolioController::class, 'update'])->middleware('throttle:10,1,portfolio.update')->name('portfolio.update');
    Route::post('/my-work/projects/{project}', [PortfolioController::class, 'addCompleted'])->name('portfolio.completed');
    Route::patch('/my-work/selected', [PortfolioController::class, 'selectWork'])->middleware('throttle:20,1,portfolio.selected')->name('portfolio.selected');
    Route::post('/my-work/items', [PortfolioController::class, 'store'])->middleware('throttle:20,1,portfolio.store')->name('portfolio.store');
    Route::patch('/my-work/items/{item}', [PortfolioController::class, 'visibility'])->name('portfolio.visibility');
    Route::patch('/my-work/items/{item}/details', [PortfolioController::class, 'updateItem'])->name('portfolio.items.update');
    Route::delete('/my-work/items/{item}', [PortfolioController::class, 'destroyItem'])->name('portfolio.items.destroy');
    Route::patch('/my-work/service-order', [PortfolioController::class, 'orderServices'])->middleware('throttle:10,1,portfolio.order')->name('portfolio.order');
    Route::post('/my-work/prices', [PortfolioController::class, 'price'])->middleware('throttle:10,1,portfolio.price')->name('portfolio.price');
    Route::delete('/my-work/services/{service}', [PortfolioController::class, 'removeService'])->whereNumber('service')->name('portfolio.services.destroy');
    Route::patch('/jobs/{job}/applications/{application}', [JobBoardController::class, 'editApplication'])->middleware('throttle:10,1,jobs.apply')->name('jobs.application.update');
    Route::delete('/jobs/{job}/applications/{application}', [JobBoardController::class, 'withdraw'])->middleware('throttle:10,1,jobs.withdraw')->name('jobs.application.destroy');
    Route::delete('/my-work/cv', [PortfolioController::class, 'removeCv'])->middleware('throttle:10,1,portfolio.cv.remove')->name('portfolio.cv.remove');
    Route::post('/jobs/{job}/apply', [JobBoardController::class, 'apply'])->middleware('throttle:10,1,jobs.apply')->name('jobs.apply');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/members/{user}', [\App\Http\Controllers\MemberController::class, 'show'])->whereUuid('user')->name('account.member');
    Route::get('/account/member-profile', [\App\Http\Controllers\MemberController::class, 'edit'])->middleware('role:client')->name('members.edit');
    Route::patch('/account/member-profile', [\App\Http\Controllers\MemberController::class, 'update'])->middleware(['role:client','throttle:10,1,member.edit'])->name('members.update');
    Route::post('/members/{user}/contact', [\App\Http\Controllers\MemberController::class, 'contact'])->middleware(['role:freelancer','throttle:6,1,member.contact'])->name('members.contact');
    Route::get('/members/{user}/cover', [AccountController::class, 'cover'])->name('account.cover');
    Route::patch('/account/display', [AccountController::class, 'display'])->middleware('throttle:10,1,account.display')->name('account.display');
    Route::patch('/account', [AccountController::class, 'update'])->middleware('throttle:10,1,account.update')->name('account.update');
    Route::post('/account/logout-others', [AccountController::class, 'logoutOthers'])->middleware('throttle:5,1,account.logout-others')->name('account.logout-others');
    Route::patch('/account/password', [AccountController::class, 'password'])->middleware('throttle:6,1,account.password')->name('account.password');
    Route::patch('/account/timezone', [AccountController::class, 'timezone'])->middleware('throttle:10,1,account.timezone')->name('account.timezone');
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('throttle:6,1,account.destroy')->name('account.destroy');
    Route::put('/portfolio/{item}/reaction', [\App\Http\Controllers\ReactionController::class, 'portfolio'])
        ->whereUuid('item')->middleware('throttle:40,1,reactions')->name('portfolio.reaction');
    Route::put('/reviews/{review}/helpful', [\App\Http\Controllers\ReactionController::class, 'review'])
        ->whereUuid('review')->middleware('throttle:40,1,reactions')->name('reviews.helpful');
    Route::post('/reviews/{review}/report', [ReviewReportController::class, 'store'])->middleware('throttle:8,1,reviews.report')->name('reviews.report');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/summary', [NotificationController::class, 'summary'])
        ->middleware('throttle:12,1,notifications.summary')->name('notifications.summary');
    Route::get('/support', [SupportController::class, 'index'])->middleware('role:client,freelancer')->name('support.index');
    Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/account-data', [AccountDataController::class, 'show'])->name('account-data.show');
    Route::get('/account-data/export', [AccountDataController::class, 'download'])->middleware('throttle:4,1,account-data.download')->name('account-data.download');
    Route::post('/account-data/delete-request', [AccountDataController::class, 'requestDeletion'])->middleware('throttle:3,1,account-data.delete')->name('account-data.delete');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->middleware('role:client,freelancer')->name('tickets.show');
    Route::post('/tickets/{ticket}/messages', [TicketController::class, 'message'])->middleware(['role:client,freelancer', 'throttle:30,1,tickets.message'])->name('tickets.message');
});
