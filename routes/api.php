<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\ZohoDeskController;
use App\Http\Controllers\ZohoOauthController;

Route::middleware(['auth'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth'])->group(function () {
    Route::prefix('leads')->group(function () {
        Route::get('/', [LeadController::class, 'index']);
        Route::get('/stats', [LeadController::class, 'stats']);
        Route::get('/search', [LeadController::class, 'search']);
        Route::get('/{lead}', [LeadController::class, 'show']);
        Route::put('/{lead}', [LeadController::class, 'update']);
        Route::delete('/{lead}', [LeadController::class, 'destroy']);
        Route::post('/{lead}/status', [LeadController::class, 'updateStatus']);
        Route::post('/{lead}/notes', [LeadController::class, 'addNote']);
    });

    // Emails API Routes
    Route::prefix('emails')->group(function () {
        Route::get('/', [EmailController::class, 'index']);
        Route::get('/stats', [EmailController::class, 'stats']);
        Route::get('/{email}', [EmailController::class, 'show']);
        Route::put('/{email}/status', [EmailController::class, 'updateStatus']);
        Route::delete('/{email}', [EmailController::class, 'destroy']);
        Route::post('/process', [EmailController::class, 'processEmails']);
    });

    // Zoho Desk API Routes
    Route::prefix('zoho')->group(function () {  
        // OAuth Routes
        Route::get('/oauth/status', [ZohoOauthController::class, 'status']);
        Route::post('/oauth/refresh', [ZohoOauthController::class, 'refresh']);
        Route::post('/oauth/disconnect', [ZohoOauthController::class, 'disconnect'])->name('disconnect');
    });
});
