<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ZoomController;
use App\Http\Controllers\ZoomAuthController;

Route::get('/', function () {
    return view('welcome');
});

// Quick test route - Create a test meeting
Route::get('/test-zoom', function () {
    try {
        $zoomService = app(\App\Services\ZoomService::class);
        
        $meeting = $zoomService->createMeeting([
            'topic' => 'Test Meeting ' . date('Y-m-d H:i:s'),
            'description' => 'Quick test meeting',
            'duration' => 30,
            'type' => 2,
        ]);
        
        return redirect()->route('zoom.meetings.join', $meeting->id)
            ->with('success', 'Test meeting created successfully!');
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to create test meeting: ' . $e->getMessage());
    }
})->name('test.zoom');

// Zoom Meeting Routes
Route::prefix('zoom')->name('zoom.')->group(function () {
    // Create meeting page (view)
    Route::get('/meetings/create', function () {
        return view('zoom.create');
    })->name('meetings.create-page');
    
    // Meeting management routes
    Route::get('/meetings', [ZoomController::class, 'index'])->name('meetings.index');
    Route::post('/meetings', [ZoomController::class, 'create'])->name('meetings.store');
    Route::get('/meetings/{id}', [ZoomController::class, 'show'])->name('meetings.show');
    Route::put('/meetings/{id}', [ZoomController::class, 'update'])->name('meetings.update');
    Route::patch('/meetings/{id}', [ZoomController::class, 'update'])->name('meetings.update');
    Route::delete('/meetings/{id}', [ZoomController::class, 'destroy'])->name('meetings.destroy');
    
    // Meeting join page (public route for joining meetings)
    Route::get('/meetings/{id}/join', [ZoomController::class, 'join'])->name('meetings.join');
    
    // SDK signature generation
    Route::post('/signature', [ZoomController::class, 'getSignature'])->name('signature');
    
    // OAuth routes (if using OAuth App for user login)
    Route::get('/auth/redirect', [ZoomAuthController::class, 'redirect'])->name('auth.redirect');
    Route::get('/auth/callback', [ZoomAuthController::class, 'callback'])->name('auth.callback');
});
