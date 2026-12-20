<?php

use App\Http\Controllers\API\Rider\CashSubmissionController;
use App\Http\Controllers\API\Rider\DashboardController;
use App\Http\Controllers\API\Rider\LoginController;
use App\Http\Controllers\API\Rider\NotificationController;
use App\Http\Controllers\API\Rider\OrderController;
use App\Http\Controllers\API\Rider\UserController;
use App\Http\Controllers\API\Rider\WithdrawController;
use Illuminate\Support\Facades\Route;

// ==========Route for rider==========
Route::prefix('/rider')->group(function () {

    // auth route
    Route::controller(LoginController::class)->group(function () {
        Route::post('/login', 'login')->name('rider.login');
        Route::post('/register', 'register')->name('rider.register');
        Route::post('/create-password', 'createPassword');
        Route::post('/send-otp', 'sendOTP');
        Route::post('/verify-otp', 'verifyOtp');
        Route::get('/check-user-status', 'checkUserStatus');
    });

    // auth middleware for rider
    Route::middleware(['auth:sanctum', 'role:driver'])->group(function () {

        // user route
        Route::controller(UserController::class)->group(function () {
            Route::get('/details', 'show');
            Route::post('/profile-update', 'update')->name('rider.profile.update');
            Route::post('/location-update', 'locationUpdate');
            // Online / offline for auto-assigned orders.
            Route::post('/online-status', 'onlineStatus');
        });

        // dashboard statistics (same figures as Admin -> Riders -> {rider})
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // cash deposits (collected cash paid into the bank)
        Route::controller(CashSubmissionController::class)->group(function () {
            Route::get('/cash-submissions', 'index');
            Route::post('/cash-submissions', 'store');
            Route::get('/cash-submissions/{submission}', 'show')->whereNumber('submission');
            Route::get('/cash-history', 'history');
        });

        // withdraw requests
        Route::get('/withdraws', [WithdrawController::class, 'index']);
        Route::post('/withdraws', [WithdrawController::class, 'store']);

        // change password
        Route::post('/change-password', [LoginController::class, 'changePassword']);

        // order route
        Route::controller(OrderController::class)->group(function () {
            Route::get('/orders', 'index');
            Route::get('/orders/details', 'show');
            Route::post('/orders/status-update', 'statusUpdate');
            // Auto-assigned orders: answer the offer.
            Route::post('/orders/accept', 'acceptOffer');
            Route::post('/orders/reject', 'rejectOffer');
            Route::get('/my-orders', 'statusWiseOrders');
        });

        // notification
        Route::controller(NotificationController::class)->group(function () {
            Route::get('/notifications', 'index');
            Route::post('/notifications', 'store');
            Route::post('/notifications/read-all', 'readAll');
            Route::post('/notifications/{notification}', 'update');
            Route::delete('/notifications/{notification}', 'delete');
        });

        // logout
        Route::get('/logout', [LoginController::class, 'logout']);
        Route::delete('/delete-account', [LoginController::class, 'deleteAccountRider']);
    });
});
