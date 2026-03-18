<?php

use App\Http\Controllers\AnalysisRatingController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImageGenerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SessionReplayController;
use App\Http\Controllers\TeamAiSettingsController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TesterPortalController;
use App\Http\Controllers\TrackingController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Asset routes
    Route::get('assets/portfolio', [AssetController::class, 'portfolio'])->name('assets.portfolio');
    Route::resource('assets', AssetController::class);
    Route::post('assets/{asset}/analyze', [AssetController::class, 'analyze'])->name('assets.analyze');
    Route::post('assets/{asset}/evaluate', [AssetController::class, 'evaluate'])->name('assets.evaluate');
    Route::get('assets/{asset}/comparison', [ComparisonController::class, 'show'])->name('assets.comparison');
    Route::get('assets/{asset}/suggestions', [ImageGenerationController::class, 'suggestions'])->name('assets.suggestions');
    Route::post('assets/{asset}/generate-image', [ImageGenerationController::class, 'generate'])->name('assets.generate-image');
    Route::post('generated-images/{generatedImage}/promote', [ImageGenerationController::class, 'promote'])->name('generated-images.promote');

    // AI settings & ratings
    Route::put('teams/{team}/ai-settings', [TeamAiSettingsController::class, 'update'])->name('teams.ai-settings.update');
    Route::put('analyses/{analysis}/rating', [AnalysisRatingController::class, 'update'])->name('analyses.rating.update');

    // Test routes
    Route::resource('tests', TestController::class);
    Route::post('tests/{test}/activate', [TestController::class, 'activate'])->name('tests.activate');
    Route::post('tests/{test}/pause', [TestController::class, 'pause'])->name('tests.pause');
    Route::post('tests/{test}/complete', [TestController::class, 'complete'])->name('tests.complete');
    Route::post('tests/{test}/heatmaps', [TestController::class, 'generateHeatmaps'])->name('tests.heatmaps.generate');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Session replay
    Route::get('sessions/{session}/replay', [SessionReplayController::class, 'show'])->name('sessions.replay');
    Route::get('sessions/{session}/replay/events', [SessionReplayController::class, 'events'])->name('sessions.replay.events');
});

// Public tester routes (no auth required)
Route::prefix('t')->name('tester.')->group(function () {
    Route::get('{shareToken}', [TesterPortalController::class, 'landing'])->name('landing');
    Route::get('{shareToken}/session', [TesterPortalController::class, 'session'])->name('session');
    Route::post('{shareToken}/session', [TesterPortalController::class, 'startSession'])->name('session.start');
    Route::post('{shareToken}/session/complete', [TesterPortalController::class, 'completeSession'])->name('session.complete');
    Route::post('{shareToken}/events', [TrackingController::class, 'storeEvents'])->name('events.store');
});
