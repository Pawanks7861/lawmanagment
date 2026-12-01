<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CauseListsController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\CourtCasesController;
use App\Http\Controllers\CourtsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeadlinesController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\DocumentTemplatesController;
use App\Http\Controllers\GeneratedDocumentsController;
use App\Http\Controllers\HearingsController;
use App\Http\Controllers\IntegrationsController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\MattersController;
use App\Http\Controllers\ModulePagesController;
use App\Http\Controllers\PaymentsController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalPagesController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\TeamController;
use App\Support\HomePath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->to(HomePath::for(Auth::user()))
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

        Route::redirect('/clients/new', '/clients/create');
        Route::redirect('/matters/new', '/matters/create');
        Route::redirect('/hearings/new', '/hearings/create');
        Route::redirect('/tasks/new', '/tasks/create');
        Route::redirect('/documents/new', '/documents/create');
        Route::redirect('/deadlines/new', '/deadlines/create');
        Route::redirect('/fees/payments/new', '/fees/payments/create');

        Route::get('/clients', [ClientsController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [ClientsController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientsController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}/edit', [ClientsController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [ClientsController::class, 'update'])->name('clients.update');
        Route::get('/clients/{client}', [ClientsController::class, 'show'])->name('clients.show');
        Route::delete('/clients/{client}', [ClientsController::class, 'destroy'])->name('clients.destroy');

        Route::get('/matters', [MattersController::class, 'index'])->name('matters.index');
        Route::get('/matters/create', [MattersController::class, 'create'])->name('matters.create');
        Route::get('/matters/court-cases', [CourtCasesController::class, 'index'])->name('matters.court-cases');
        Route::get('/matters/court-cases/new', [CourtCasesController::class, 'create'])->name('matters.court-cases.create');
        Route::post('/matters/court-cases', [CourtCasesController::class, 'store'])->name('matters.court-cases.store');
        Route::get('/matters/court-cases/{courtCase}/edit', [CourtCasesController::class, 'edit'])->name('matters.court-cases.edit');
        Route::put('/matters/court-cases/{courtCase}', [CourtCasesController::class, 'update'])->name('matters.court-cases.update');
        Route::delete('/matters/court-cases/{courtCase}', [CourtCasesController::class, 'destroy'])->name('matters.court-cases.destroy');
        Route::post('/matters', [MattersController::class, 'store'])->name('matters.store');
        Route::get('/matters/{matter}/edit', [MattersController::class, 'edit'])->name('matters.edit');
        Route::put('/matters/{matter}', [MattersController::class, 'update'])->name('matters.update');
        Route::get('/matters/{matter}', [MattersController::class, 'show'])->name('matters.show');
        Route::delete('/matters/{matter}', [MattersController::class, 'destroy'])->name('matters.destroy');
        Route::get('/court-cases', [CourtCasesController::class, 'index'])->name('court-cases.index');

        Route::get('/hearings', [HearingsController::class, 'index'])->name('hearings.index');
        Route::get('/hearings/create', [HearingsController::class, 'create'])->name('hearings.create');
        Route::get('/hearings/calendar', [ModulePagesController::class, 'hearingsCalendar'])->name('hearings.calendar');
        Route::get('/hearings/diary', [HearingsController::class, 'diary'])->name('hearings.diary');
        Route::post('/hearings', [HearingsController::class, 'store'])->name('hearings.store');
        Route::get('/hearings/{hearing}/edit', [HearingsController::class, 'edit'])->name('hearings.edit');
        Route::put('/hearings/{hearing}', [HearingsController::class, 'update'])->name('hearings.update');
        Route::get('/hearings/{hearing}', [HearingsController::class, 'show'])->name('hearings.show');
        Route::delete('/hearings/{hearing}', [HearingsController::class, 'destroy'])->name('hearings.destroy');

        Route::get('/my-legal-day', [ModulePagesController::class, 'myLegalDay'])->name('my-legal-day');
        Route::get('/cause-lists', [CauseListsController::class, 'index'])->name('cause-lists.index');
        Route::get('/cause-lists/new', [CauseListsController::class, 'create'])->name('cause-lists.create');
        Route::post('/cause-lists', [CauseListsController::class, 'store'])->name('cause-lists.store');
        Route::delete('/cause-lists/{causeList}', [CauseListsController::class, 'destroy'])->name('cause-lists.destroy');

        Route::get('/deadlines', [DeadlinesController::class, 'index'])->name('deadlines.index');
        Route::get('/deadlines/create', [DeadlinesController::class, 'create'])->name('deadlines.create');
        Route::post('/deadlines', [DeadlinesController::class, 'store'])->name('deadlines.store');
        Route::get('/deadlines/{deadline}/edit', [DeadlinesController::class, 'edit'])->name('deadlines.edit');
        Route::put('/deadlines/{deadline}', [DeadlinesController::class, 'update'])->name('deadlines.update');
        Route::delete('/deadlines/{deadline}', [DeadlinesController::class, 'destroy'])->name('deadlines.destroy');

        Route::get('/documents', [DocumentsController::class, 'index'])->name('documents.index');
        Route::get('/documents/create', [DocumentsController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentsController::class, 'store'])->name('documents.store');

        Route::get('/documents/templates', [DocumentTemplatesController::class, 'index'])->name('documents.templates');
        Route::get('/documents/templates/create', [DocumentTemplatesController::class, 'create'])->name('documents.templates.create');
        Route::post('/documents/templates', [DocumentTemplatesController::class, 'store'])->name('documents.templates.store');
        Route::get('/documents/templates/{document_template}', [DocumentTemplatesController::class, 'show'])->name('documents.templates.show');
        Route::get('/documents/templates/{document_template}/edit', [DocumentTemplatesController::class, 'edit'])->name('documents.templates.edit');
        Route::put('/documents/templates/{document_template}', [DocumentTemplatesController::class, 'update'])->name('documents.templates.update');
        Route::delete('/documents/templates/{document_template}', [DocumentTemplatesController::class, 'destroy'])->name('documents.templates.destroy');
        Route::post('/documents/templates/{document_template}/preview', [DocumentTemplatesController::class, 'preview'])->name('documents.templates.preview');
        Route::post('/documents/templates/{document_template}/generate', [DocumentTemplatesController::class, 'generate'])->name('documents.templates.generate');

        Route::get('/documents/generated', [GeneratedDocumentsController::class, 'index'])->name('documents.generated');
        Route::get('/documents/generated/{generated_document}', [GeneratedDocumentsController::class, 'show'])->name('documents.generated.show');
        Route::put('/documents/generated/{generated_document}', [GeneratedDocumentsController::class, 'update'])->name('documents.generated.update');

        Route::get('/documents/ai-drafting', [ModulePagesController::class, 'documentsAiDrafting'])->name('documents.ai-drafting');
        Route::get('/documents/{document}/edit', [DocumentsController::class, 'edit'])->name('documents.edit');
        Route::put('/documents/{document}', [DocumentsController::class, 'update'])->name('documents.update');
        Route::get('/documents/{document}', [DocumentsController::class, 'show'])->name('documents.show');
        Route::delete('/documents/{document}', [DocumentsController::class, 'destroy'])->name('documents.destroy');

        Route::get('/tasks', [TasksController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/create', [TasksController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TasksController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{task}/edit', [TasksController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{task}', [TasksController::class, 'update'])->name('tasks.update');
        Route::get('/tasks/{task}', [TasksController::class, 'show'])->name('tasks.show');
        Route::delete('/tasks/{task}', [TasksController::class, 'destroy'])->name('tasks.destroy');

        Route::get('/fees', [ModulePagesController::class, 'feesHub'])->name('fees.index');
        Route::get('/fees/entries', [ModulePagesController::class, 'feeEntries'])->name('fees.entries');
        Route::get('/fees/agreements', [ModulePagesController::class, 'feeAgreements'])->name('fees.agreements');
        Route::get('/fees/expenses', [ModulePagesController::class, 'feeExpenses'])->name('fees.expenses');
        Route::get('/fees/invoices', [InvoicesController::class, 'index'])->name('fees.invoices');
        Route::get('/fees/invoices/new', [InvoicesController::class, 'create'])->name('fees.invoices.create');
        Route::post('/fees/invoices', [InvoicesController::class, 'store'])->name('fees.invoices.store');
        Route::get('/fees/invoices/{invoice}', [InvoicesController::class, 'show'])->name('fees.invoices.show');
        Route::get('/fees/payments', [PaymentsController::class, 'index'])->name('fees.payments');
        Route::get('/fees/payments/create', [PaymentsController::class, 'create'])->name('fees.payments.create');
        Route::post('/fees/payments', [PaymentsController::class, 'store'])->name('fees.payments.store');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::get('/team/create', [TeamController::class, 'create'])->name('team.create');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::get('/team/workload', [TeamController::class, 'workload'])->name('team.workload');
        Route::post('/team/tasks/{task}/reassign', [TeamController::class, 'reassignTask'])->name('team.tasks.reassign');
        Route::get('/team/{member}/edit', [TeamController::class, 'edit'])->name('team.edit');
        Route::put('/team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');

        Route::get('/ai', [ModulePagesController::class, 'aiAssistant'])->name('ai.index');
        Route::get('/ai/research', [ModulePagesController::class, 'aiResearch'])->name('ai.research');
        Route::get('/notifications', [ModulePagesController::class, 'notifications'])->name('notifications.index');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/chamber', [SettingsController::class, 'updateChamber'])->name('settings.chamber.update');
        Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
        Route::get('/settings/courts', [CourtsController::class, 'index'])->name('settings.courts');
        Route::get('/settings/courts/create', [CourtsController::class, 'create'])->name('settings.courts.create');
        Route::post('/settings/courts', [CourtsController::class, 'store'])->name('settings.courts.store');
        Route::get('/settings/courts/{court}/edit', [CourtsController::class, 'edit'])->name('settings.courts.edit');
        Route::put('/settings/courts/{court}', [CourtsController::class, 'update'])->name('settings.courts.update');
        Route::delete('/settings/courts/{court}', [CourtsController::class, 'destroy'])->name('settings.courts.destroy');
        Route::get('/settings/roles', [SettingsController::class, 'roles'])->name('settings.roles');
        Route::get('/settings/roles/create', [SettingsController::class, 'createRole'])->name('settings.roles.create');
        Route::post('/settings/roles', [SettingsController::class, 'storeRole'])->name('settings.roles.store');
        Route::get('/settings/roles/{role}/edit', [SettingsController::class, 'editRole'])->name('settings.roles.edit');
        Route::put('/settings/roles/{role}', [SettingsController::class, 'updateRole'])->name('settings.roles.update');
        Route::delete('/settings/roles/{role}', [SettingsController::class, 'destroyRole'])->name('settings.roles.destroy');
        Route::get('/settings/integrations', [IntegrationsController::class, 'index'])->name('settings.integrations');
        Route::post('/settings/integrations', [IntegrationsController::class, 'store'])->name('settings.integrations.store');
        Route::post('/settings/integrations/{integration}/test', [IntegrationsController::class, 'test'])->name('settings.integrations.test');
        Route::post('/settings/integrations/{integration}/enable', [IntegrationsController::class, 'enable'])->name('settings.integrations.enable');
        Route::post('/settings/integrations/{integration}/disable', [IntegrationsController::class, 'disable'])->name('settings.integrations.disable');
        Route::get('/settings/ai', [ModulePagesController::class, 'settingsAi'])->name('settings.ai');
        Route::get('/settings/security', [ModulePagesController::class, 'settingsSecurity'])->name('settings.security');
    });

    // Legacy Platform UI removed — chamber product only.
    Route::redirect('/platform', '/dashboard');
    Route::redirect('/platform/{any}', '/dashboard')->where('any', '.*');

    Route::middleware('client.portal')->prefix('portal')->group(function () {
        Route::get('/dashboard', PortalDashboardController::class)->name('portal.dashboard');
        Route::get('/matters', [PortalPagesController::class, 'matters'])->name('portal.matters');
        Route::get('/hearings', [PortalPagesController::class, 'hearings'])->name('portal.hearings');
        Route::get('/documents', [PortalPagesController::class, 'documents'])->name('portal.documents');
        Route::get('/invoices', [PortalPagesController::class, 'invoices'])->name('portal.invoices');
        Route::get('/messages', [PortalPagesController::class, 'messages'])->name('portal.messages');
        Route::get('/profile', [PortalPagesController::class, 'profile'])->name('portal.profile');
    });
});
