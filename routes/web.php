<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CauseListsController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\CourtCasesController;
use App\Http\Controllers\CourtsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeadlinesController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\HearingsController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\MattersController;
use App\Http\Controllers\PaymentsController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $frontend = rtrim((string) config('app.frontend_url'), '/');
    $appUrl = rtrim((string) config('app.url'), '/');

    // Primary product UI is the developed Next.js app in frontend/.
    if ($frontend !== '' && $frontend !== $appUrl) {
        return redirect()->away($frontend.'/login');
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
        Route::get('/clients/{client}', [ClientsController::class, 'show'])->name('clients.show');
        Route::delete('/clients/{client}', [ClientsController::class, 'destroy'])->name('clients.destroy');

        Route::get('/matters', [MattersController::class, 'index'])->name('matters.index');
        Route::get('/matters/create', [MattersController::class, 'create'])->name('matters.create');
        Route::post('/matters', [MattersController::class, 'store'])->name('matters.store');
        Route::get('/matters/{matter}', [MattersController::class, 'show'])->name('matters.show');
        Route::delete('/matters/{matter}', [MattersController::class, 'destroy'])->name('matters.destroy');

        Route::get('/court-cases', [CourtCasesController::class, 'index'])->name('court-cases.index');

        Route::get('/hearings', [HearingsController::class, 'index'])->name('hearings.index');
        Route::get('/hearings/create', [HearingsController::class, 'create'])->name('hearings.create');
        Route::post('/hearings', [HearingsController::class, 'store'])->name('hearings.store');
        Route::delete('/hearings/{hearing}', [HearingsController::class, 'destroy'])->name('hearings.destroy');
        Route::get('/hearings/diary', [HearingsController::class, 'diary'])->name('hearings.diary');

        Route::get('/cause-lists', [CauseListsController::class, 'index'])->name('cause-lists.index');
        Route::get('/deadlines', [DeadlinesController::class, 'index'])->name('deadlines.index');

        Route::get('/tasks', [TasksController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/create', [TasksController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TasksController::class, 'store'])->name('tasks.store');
        Route::delete('/tasks/{task}', [TasksController::class, 'destroy'])->name('tasks.destroy');

        Route::get('/documents', [DocumentsController::class, 'index'])->name('documents.index');

        Route::get('/fees/invoices', [InvoicesController::class, 'index'])->name('fees.invoices');
        Route::get('/fees/payments', [PaymentsController::class, 'index'])->name('fees.payments');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/courts', [CourtsController::class, 'index'])->name('settings.courts');
        Route::get('/settings/roles', [SettingsController::class, 'roles'])->name('settings.roles');
    });
});
