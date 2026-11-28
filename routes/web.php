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
    $frontend = rtrim((string) config('app.frontend_url'), '/');
    $appUrl = rtrim((string) config('app.url'), '/');

    // Primary product UI is the Next.js SPA when FRONTEND_URL is set apart from APP_URL.
    if ($frontend !== '' && $frontend !== $appUrl) {
        return redirect()->away($frontend);
    }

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
        Route::get('/clients/create', [ClientsController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientsController::class, 'store'])->name('clients.store');
        Route::delete('/clients/{client}', [ClientsController::class, 'destroy'])->name('clients.destroy');

        Route::get('/matters', [MattersController::class, 'index'])->name('matters.index');
        Route::get('/matters/create', [MattersController::class, 'create'])->name('matters.create');
        Route::post('/matters', [MattersController::class, 'store'])->name('matters.store');
        Route::delete('/matters/{matter}', [MattersController::class, 'destroy'])->name('matters.destroy');

        Route::get('/hearings', [HearingsController::class, 'index'])->name('hearings.index');
        Route::get('/hearings/create', [HearingsController::class, 'create'])->name('hearings.create');
        Route::post('/hearings', [HearingsController::class, 'store'])->name('hearings.store');
        Route::delete('/hearings/{hearing}', [HearingsController::class, 'destroy'])->name('hearings.destroy');

        Route::get('/tasks', [TasksController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/create', [TasksController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TasksController::class, 'store'])->name('tasks.store');
        Route::delete('/tasks/{task}', [TasksController::class, 'destroy'])->name('tasks.destroy');

        Route::get('/documents', [DocumentsController::class, 'index'])->name('documents.index');
        Route::get('/fees/invoices', [InvoicesController::class, 'index'])->name('fees.invoices');
    });
});
