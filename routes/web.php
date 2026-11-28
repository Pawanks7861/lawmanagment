<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\HearingsController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\MattersController;
use App\Http\Controllers\TasksController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'user.active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('chamber')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/clients', [ClientsController::class, 'index'])->name('clients.index');
        Route::get('/matters', [MattersController::class, 'index'])->name('matters.index');
        Route::get('/hearings', [HearingsController::class, 'index'])->name('hearings.index');
        Route::get('/tasks', [TasksController::class, 'index'])->name('tasks.index');
        Route::get('/documents', [DocumentsController::class, 'index'])->name('documents.index');
        Route::get('/fees/invoices', [InvoicesController::class, 'index'])->name('fees.invoices');
    });
});
