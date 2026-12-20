<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AppShellController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Installable app files: public, without a session, so they can be cached.
Route::withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->controller(AppShellController::class)->group(function () {
        Route::get('manifest.webmanifest', 'manifest')->name('manifest');
        Route::get('sw.js', 'serviceWorker')->name('service-worker');
        Route::get('offline', 'offline')->name('offline');
        Route::get('icon-{size}.png', 'icon')->whereIn('size', AppShellController::ICON_SIZES)->name('icon');
    });

Route::post('language', LanguageController::class)->name('language');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
});

// no_store: after signing out, the back button must not show financial pages.
Route::middleware(['auth', 'auth.session', 'active', 'cache.headers:no_store'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', SummaryController::class)->name('summary');

    // Income / expense sections
    Route::get('entries/{section}', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('entries/{section}/new', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('entries/{section}', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('entry/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('entry/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('entry/{transaction}', [TransactionController::class, 'destroy'])
        ->middleware('delete.password')->name('transactions.destroy');

    // Installments
    Route::get('installments', [InstallmentController::class, 'index'])->name('installments.index');
    Route::get('installments/new', [InstallmentController::class, 'create'])->name('installments.create');
    Route::post('installments', [InstallmentController::class, 'store'])->name('installments.store');
    Route::get('installments/{plan}', [InstallmentController::class, 'show'])->name('installments.show');
    Route::get('installments/{plan}/edit', [InstallmentController::class, 'edit'])->name('installments.edit');
    Route::put('installments/{plan}', [InstallmentController::class, 'update'])->name('installments.update');
    Route::delete('installments/{plan}', [InstallmentController::class, 'destroy'])
        ->middleware('delete.password')->name('installments.destroy');
    Route::put('installment-payments/{installment}', [InstallmentController::class, 'pay'])->name('installments.pay');

    // Inventory
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventory/new', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('inventory/{item}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::put('inventory/{item}/stock', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::delete('inventory/{item}', [InventoryController::class, 'destroy'])
        ->middleware('delete.password')->name('inventory.destroy');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');

    Route::get('password', [ProfileController::class, 'edit'])->name('password.edit');
    Route::put('password', [ProfileController::class, 'update'])->name('password.update');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/new', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('delete.password')->name('users.destroy');
    Route::get('logs', ActivityLogController::class)->name('logs.index');

    Route::middleware('admin')->group(function () {
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    });
});

// Addresses of earlier versions, which were in Turkish, so bookmarks and installed apps keep working.
Route::get('{path}', LegacyRedirectController::class)
    ->where('path', '(giris|kayitlar|kayit|taksitler|envanter|kategoriler|sifre|kullanicilar|loglar)(/.*)?');
