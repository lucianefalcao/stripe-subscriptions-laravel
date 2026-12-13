<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\CancellationController;
use App\Http\Controllers\Billing\CheckoutController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/pricing');
Route::get('/pricing', PricingController::class)->name('pricing');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/checkout/{plan}/{interval}', CheckoutController::class)->name('checkout');

    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'show'])->name('show');
        Route::post('/swap', [BillingController::class, 'swap'])->name('swap');
        Route::post('/resume', [BillingController::class, 'resume'])->name('resume');
        Route::get('/portal', [BillingController::class, 'portal'])->name('portal');

        Route::get('/cancel', [CancellationController::class, 'create'])->name('cancel');
        Route::post('/cancel', [CancellationController::class, 'store'])->name('cancel.store');
        Route::get('/cancel/{attempt}', [CancellationController::class, 'offers'])->name('cancel.offers');
        Route::post('/cancel/{attempt}/offers/{offer}', [CancellationController::class, 'accept'])->name('cancel.accept');
        Route::post('/cancel/{attempt}/confirm', [CancellationController::class, 'confirm'])->name('cancel.confirm');
    });
});
