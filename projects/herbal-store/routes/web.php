<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/products', [StorefrontController::class, 'index'])->name('products.index');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->middleware('throttle:search')->name('search.suggestions');
Route::get('/products/{product:slug}', [StorefrontController::class, 'show'])->name('products.show');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');

Route::get('/our-story', [PageController::class, 'story'])->name('pages.story');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/faq', [PageController::class, 'faq'])->name('pages.faq');
Route::get('/shipping-delivery', [PageController::class, 'shipping'])->name('pages.shipping');
Route::get('/returns-refunds', [PageController::class, 'returns'])->name('pages.returns');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms-of-service', [PageController::class, 'terms'])->name('pages.terms');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{product}', [CartController::class, 'store'])->middleware('throttle:cart')->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->middleware('throttle:cart')->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->middleware('throttle:cart')->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.submit');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:password-email')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset')->name('password.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/account/orders', [AccountController::class, 'orders'])->middleware('auth')->name('account.orders');

Route::get('/skin-analysis', [QuizController::class, 'show'])->name('quiz.show');
Route::post('/skin-analysis', [QuizController::class, 'submit'])->middleware('throttle:quiz')->name('quiz.submit');
Route::get('/skin-analysis/result', [QuizController::class, 'result'])->name('quiz.result');
Route::post('/skin-analysis/routine', [QuizController::class, 'addRoutine'])->middleware('throttle:cart')->name('quiz.routine');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.submit');

    Route::get('/two-factor-challenge', [\App\Http\Controllers\Admin\TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\Admin\TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.verify');

    Route::middleware('admin')->group(function (): void {
        Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/orders', [\App\Http\Controllers\Admin\OrdersController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [\App\Http\Controllers\Admin\OrdersController::class, 'export'])->name('orders.export');
        Route::get('/orders/{order}', [\App\Http\Controllers\Admin\OrdersController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/print', [\App\Http\Controllers\Admin\OrdersController::class, 'print'])->name('orders.print');
        Route::get('/orders/{order}/edit', [\App\Http\Controllers\Admin\OrdersController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}/details', [\App\Http\Controllers\Admin\OrdersController::class, 'updateDetails'])->name('orders.details.update');
        Route::patch('/orders/{order}', [\App\Http\Controllers\Admin\OrdersController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/action', [\App\Http\Controllers\Admin\OrdersController::class, 'action'])->name('orders.action');

        Route::get('/deliveries', [\App\Http\Controllers\Admin\DeliveriesController::class, 'index'])->name('deliveries.index');

        Route::resource('/products', \App\Http\Controllers\Admin\ProductsController::class)->except(['show']);
        Route::patch('/products/{product}/images/{image}', [\App\Http\Controllers\Admin\ProductsController::class, 'updateImage'])->name('products.images.update');
        Route::delete('/products/{product}/images/{image}', [\App\Http\Controllers\Admin\ProductsController::class, 'destroyImage'])->name('products.images.destroy');

        Route::resource('/categories', \App\Http\Controllers\Admin\CategoriesController::class)->except(['show']);
        Route::resource('/ingredients', \App\Http\Controllers\Admin\IngredientsController::class)->except(['show']);

        Route::get('/customers', [\App\Http\Controllers\Admin\CustomersController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [\App\Http\Controllers\Admin\CustomersController::class, 'show'])->name('customers.show');
        Route::delete('/customers/{customer}', [\App\Http\Controllers\Admin\CustomersController::class, 'destroy'])->name('customers.destroy');

        Route::resource('/quiz-questions', \App\Http\Controllers\Admin\QuizQuestionController::class)->except(['show'])->parameters(['quiz-questions' => 'quizQuestion']);
        Route::get('/quiz-submissions', [\App\Http\Controllers\Admin\QuizSubmissionController::class, 'index'])->name('quiz-submissions.index');
        Route::get('/quiz-submissions/{submission}', [\App\Http\Controllers\Admin\QuizSubmissionController::class, 'show'])->name('quiz-submissions.show');

        Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');

        Route::get('/activity', [\App\Http\Controllers\Admin\ActivityController::class, 'index'])->name('activity.index');
        Route::get('/notifications/orders', [\App\Http\Controllers\Admin\OrderAlertsController::class, 'index'])->name('notifications.orders');
        Route::post('/notifications/orders/seen', [\App\Http\Controllers\Admin\OrderAlertsController::class, 'seen'])->name('notifications.orders.seen');

        Route::get('/security', [\App\Http\Controllers\Admin\SecurityController::class, 'edit'])->name('security.edit');
        Route::put('/security/password', [\App\Http\Controllers\Admin\SecurityController::class, 'updatePassword'])->middleware('throttle:two-factor')->name('security.password');
        Route::post('/security/two-factor', [\App\Http\Controllers\Admin\SecurityController::class, 'enableTwoFactor'])->middleware('throttle:two-factor')->name('security.two-factor.enable');
        Route::post('/security/two-factor/confirm', [\App\Http\Controllers\Admin\SecurityController::class, 'confirmTwoFactor'])->middleware('throttle:two-factor')->name('security.two-factor.confirm');
        Route::post('/security/two-factor/recovery-codes', [\App\Http\Controllers\Admin\SecurityController::class, 'regenerateRecoveryCodes'])->middleware('throttle:two-factor')->name('security.two-factor.recovery-codes');
        Route::delete('/security/two-factor', [\App\Http\Controllers\Admin\SecurityController::class, 'disableTwoFactor'])->middleware('throttle:two-factor')->name('security.two-factor.disable');
    });
});
