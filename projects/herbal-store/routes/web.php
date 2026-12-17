<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/products', [StorefrontController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [StorefrontController::class, 'show'])->name('products.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/account/orders', [AccountController::class, 'orders'])->middleware('auth')->name('account.orders');

Route::get('/skin-analysis', [QuizController::class, 'show'])->name('quiz.show');
Route::post('/skin-analysis', [QuizController::class, 'submit'])->name('quiz.submit');
Route::get('/skin-analysis/result', [QuizController::class, 'result'])->name('quiz.result');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [\App\Http\Controllers\Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');

    Route::middleware('admin')->group(function (): void {
        Route::post('/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/orders', [\App\Http\Controllers\Admin\OrdersController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [\App\Http\Controllers\Admin\OrdersController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}', [\App\Http\Controllers\Admin\OrdersController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/action', [\App\Http\Controllers\Admin\OrdersController::class, 'action'])->name('orders.action');

        Route::get('/deliveries', [\App\Http\Controllers\Admin\DeliveriesController::class, 'index'])->name('deliveries.index');

        Route::resource('/products', \App\Http\Controllers\Admin\ProductsController::class)->except(['show']);
        Route::patch('/products/{product}/images/{image}', [\App\Http\Controllers\Admin\ProductsController::class, 'updateImage'])->name('products.images.update');
        Route::delete('/products/{product}/images/{image}', [\App\Http\Controllers\Admin\ProductsController::class, 'destroyImage'])->name('products.images.destroy');

        Route::resource('/categories', \App\Http\Controllers\Admin\CategoriesController::class)->except(['show']);

        Route::get('/customers', [\App\Http\Controllers\Admin\CustomersController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [\App\Http\Controllers\Admin\CustomersController::class, 'show'])->name('customers.show');

        Route::resource('/quiz-questions', \App\Http\Controllers\Admin\QuizQuestionController::class)->except(['show'])->parameters(['quiz-questions' => 'quizQuestion']);
        Route::get('/quiz-submissions', [\App\Http\Controllers\Admin\QuizSubmissionController::class, 'index'])->name('quiz-submissions.index');
        Route::get('/quiz-submissions/{submission}', [\App\Http\Controllers\Admin\QuizSubmissionController::class, 'show'])->name('quiz-submissions.show');

        Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');
    });
});
