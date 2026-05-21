<?php

use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('throttle:10,1')->group(function () {
    Route::get('/confirm/{token}', [SubscriptionController::class, 'confirm']);
    Route::get('/unsubscribe/{token}', [SubscriptionController::class, 'unsubscribe']);
});
