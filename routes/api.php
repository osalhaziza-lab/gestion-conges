<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\AdminLeaveController;
use Illuminate\Support\Facades\Route;


Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});


Route::middleware('auth:api')->group(function () {

    
    Route::prefix('auth')->group(function () {
        Route::get('/me',      [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('leave')->group(function () {
        Route::get('/',        [LeaveController::class, 'index']);
        

        Route::post('/request', [LeaveController::class, 'request']);
        
    });

});


Route::middleware(['auth:api', 'check.role:admin'])->prefix('admin')->group(function () {

    Route::prefix('leave/{user}')->group(function () {
        Route::post('/credit', [AdminLeaveController::class, 'credit']);
     
        Route::post('/debit',  [AdminLeaveController::class, 'debit']);
       
    });

});


