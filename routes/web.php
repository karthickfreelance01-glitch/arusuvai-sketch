<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AdminPlanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MealChangeController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Arusuvai Star Restaurant LLC – routes
|--------------------------------------------------------------------------
| Public pages are open. Booking, meal change and /account need a login.
| /admin needs a user with is_admin = 1.
*/

// Language switch (English, Tamil, Malayalam, Hindi)
Route::get('lang/{locale}', function (string $locale) {
    if (array_key_exists($locale, config('arusuvai.languages'))) {
        session(['locale' => $locale]);
        auth()->user()?->update(['preferred_language' => $locale]);
    }
    return back();
})->name('lang');

// Public website
Route::view('/', 'pages.home')->name('home');
Route::view('/menu', 'pages.menu')->name('menu');
Route::view('/mess-menu', 'pages.mess-menu')->name('mess-menu');

// Login / register (email + password)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Booking, payment and meal change (login required)
Route::middleware('auth')->group(function () {
    Route::get('/book-now', [PaymentController::class, 'create'])->name('book');
    Route::post('/checkout', [PaymentController::class, 'checkout'])->name('checkout');
    Route::get('/pay/{reference}', [PaymentController::class, 'pay'])->name('pay');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
    Route::get('/meal-change', [MealChangeController::class, 'create'])->name('meal-change');
    Route::post('/meal-change', [MealChangeController::class, 'store'])->name('meal-change.store');
});
Route::post('/stripe/webhook', [PaymentController::class, 'webhook'])->name('stripe.webhook');

// Customer dashboard
Route::prefix('account')->name('account.')->middleware('auth')->controller(AccountController::class)->group(function () {
    Route::get('/', 'overview')->name('home');
    Route::get('/subscription', 'subscription')->name('subscription');
    Route::post('/subscription/request', 'storeRequest')->name('request');
    Route::delete('/subscription/request/{subscriptionRequest}', 'cancelRequest')->name('request.cancel');
    Route::get('/notifications', 'notifications')->name('notifications');
    Route::post('/notifications/read', 'markRead')->name('notifications.read');
    Route::post('/notifications/prefs', 'savePrefs')->name('notifications.prefs');
    Route::get('/invoice/{payment}', 'invoice')->name('invoice');
    Route::get('/profile', 'profile')->name('profile');
    Route::put('/profile', 'updateProfile')->name('profile.update');
    Route::put('/profile/password', 'updatePassword')->name('profile.password');
});

// Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('home');

    Route::get('/subscribers', [Admin\SubscriptionController::class, 'index'])->name('subscribers');
    Route::get('/subscribers/create', [Admin\SubscriptionController::class, 'create'])->name('subscribers.create');
    Route::post('/subscribers', [Admin\SubscriptionController::class, 'store'])->name('subscribers.store');
    Route::get('/subscribers/{subscription}', [Admin\SubscriptionController::class, 'show'])->name('subscribers.show');
    Route::get('/subscribers/{subscription}/edit', [Admin\SubscriptionController::class, 'edit'])->name('subscribers.edit');
    Route::put('/subscribers/{subscription}', [Admin\SubscriptionController::class, 'update'])->name('subscribers.update');
    Route::post('/subscribers/{subscription}/status', [Admin\SubscriptionController::class, 'status'])->name('subscribers.status');
    Route::post('/subscribers/{subscription}/paid', [Admin\SubscriptionController::class, 'markPaid'])->name('subscribers.paid');
    Route::delete('/subscribers/{subscription}', [Admin\SubscriptionController::class, 'destroy'])->name('subscribers.destroy');

    Route::get('/requests', [Admin\RequestController::class, 'index'])->name('requests');
    Route::post('/meal-changes/{mealChange}/{action}', [Admin\RequestController::class, 'mealChange'])->name('meal-changes.action');
    Route::post('/requests/{subscriptionRequest}/{action}', [Admin\RequestController::class, 'subscriptionRequest'])->name('requests.action');

    Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans');
    Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{key}', [AdminPlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{key}', [AdminPlanController::class, 'destroy'])->name('plans.destroy');

    Route::get('/menu', [Admin\MenuController::class, 'index'])->name('menu');
    Route::post('/dishes', [Admin\MenuController::class, 'storeDish'])->name('dishes.store');
    Route::put('/dishes/{dish}', [Admin\MenuController::class, 'updateDish'])->name('dishes.update');
    Route::delete('/dishes/{dish}', [Admin\MenuController::class, 'destroyDish'])->name('dishes.destroy');
    Route::post('/menu-items', [Admin\MenuController::class, 'storeItem'])->name('menu-items.store');
    Route::post('/menu-items/{menuItem}/default', [Admin\MenuController::class, 'makeDefault'])->name('menu-items.default');
    Route::delete('/menu-items/{menuItem}', [Admin\MenuController::class, 'destroyItem'])->name('menu-items.destroy');

    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments');
    Route::get('/payments/export', [Admin\PaymentController::class, 'export'])->name('payments.export');
    Route::post('/payments/{payment}/paid', [Admin\PaymentController::class, 'markPaid'])->name('payments.paid');
    Route::get('/payments/{payment}/invoice', [Admin\PaymentController::class, 'invoice'])->name('payments.invoice');
    Route::post('/payments/{payment}/invoice', [Admin\PaymentController::class, 'sendInvoice'])->name('payments.invoice.send');

    Route::get('/marketing', [Admin\CouponController::class, 'index'])->name('marketing');
    Route::post('/coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::put('/coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

    Route::get('/notifications', [Admin\MessageController::class, 'index'])->name('notifications');
    Route::post('/templates', [Admin\MessageController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [Admin\MessageController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [Admin\MessageController::class, 'destroy'])->name('templates.destroy');
    Route::post('/notifications/send', [Admin\MessageController::class, 'send'])->name('notifications.send');
});
