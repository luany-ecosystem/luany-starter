<?php

use App\Controllers\Auth\EmailVerificationController;
use App\Controllers\Auth\PasswordController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\Auth\SessionController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Middleware\ThrottleForms;
use Luany\Core\Routing\Route;
use Luany\Framework\Http\Middleware\Authenticate;
use Luany\Framework\Http\Middleware\EnsureEmailIsVerified;
use Luany\Framework\Http\Middleware\RedirectIfAuthenticated;
use Luany\Framework\Http\Middleware\ValidateSignature;

Route::get('/', [HomeController::class, 'index'])->name('home');

// ── Visitors ──────────────────────────────────────────────────────────────────
Route::middleware(RedirectIfAuthenticated::class)->group(function () {
    Route::get('/login', [SessionController::class, 'show'])->name('login');
    Route::post('/login', [SessionController::class, 'login'])->middleware(ThrottleForms::class);

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware(ThrottleForms::class);

    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'send'])->middleware(ThrottleForms::class);

    Route::get('/reset-password', [PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware(ThrottleForms::class);
});

// ── The link in the email works with or without a session ─────────────────────
Route::get('/email/verify', [EmailVerificationController::class, 'verify'])
    ->name('email.verify')
    ->middleware(ValidateSignature::class);

// ── Logged in ─────────────────────────────────────────────────────────────────
Route::middleware(Authenticate::class)->group(function () {
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');

    Route::get('/email/verify-notice', [EmailVerificationController::class, 'notice'])->name('email.notice');
    Route::post('/email/resend', [EmailVerificationController::class, 'resend'])
        ->name('email.resend')
        ->middleware(ThrottleForms::class);

    Route::middleware(EnsureEmailIsVerified::class)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });
});
