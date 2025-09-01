<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ZohoOauthController;

// Load auth routes first
require __DIR__.'/auth.php';

// Test route to check authentication
Route::get('/test-auth', function () {
    return response()->json([
        'authenticated' => \Illuminate\Support\Facades\Auth::check(),
        'user' => \Illuminate\Support\Facades\Auth::user(),
        'session_id' => session()->getId()
    ]);
});

// Public route - redirect to login if not authenticated
Route::get('/', function () {
    return redirect('/login');
});

// Dashboard routes - protected by authentication
Route::middleware(['auth'])->group(function () {
    // Dashboard SPA route
    Route::get('/dashboard', function () {
        return view('app');
    })->name('dashboard');
    
    // Zoho OAuth routes
    Route::prefix('zoho/oauth')->group(function () {
        Route::get('/', [ZohoOauthController::class, 'index'])->name('zoho.oauth.index');
        Route::get('/authorize', [ZohoOauthController::class, 'authorize'])->name('zoho.oauth.authorize');
        Route::get('/callback', [ZohoOauthController::class, 'callback'])->name('zoho.oauth.callback');
        Route::post('/disconnect', [ZohoOauthController::class, 'disconnect'])->name('zoho.oauth.disconnect');
        Route::post('/refresh', [ZohoOauthController::class, 'refresh'])->name('zoho.oauth.refresh');
    });
    
    // Catch-all route for Vue.js SPA - must be last
    // Exclude auth routes from catch-all
    Route::get('/{any}', function () {
        return view('app');
    })->where('any', '^(?!login|register|logout|forgot-password|reset-password|verify-email).*$');
});
