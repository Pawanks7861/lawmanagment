<?php

use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Auth\TwoFactor\TwoFactorChallengeController;
use App\Http\Controllers\Api\V1\Auth\TwoFactor\TwoFactorManageController;
use App\Http\Controllers\Api\V1\Auth\TwoFactor\TwoFactorSetupController;
use App\Http\Controllers\Api\V1\ChamberSecuritySettingsController;
use App\Http\Controllers\Api\V1\CalendarController;
use App\Http\Controllers\Api\V1\CauseListController;
use App\Http\Controllers\Api\V1\CauseListEntryController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ClientMessageController;
use App\Http\Controllers\Api\V1\ClientUpdateController;
use App\Http\Controllers\Api\V1\ConflictCheckController;
use App\Http\Controllers\Api\V1\ConflictCheckStoreController;
use App\Http\Controllers\Api\V1\GeneratedDocumentController;
use App\Http\Controllers\Api\V1\CourtCaseController;
use App\Http\Controllers\Api\V1\CourtCaseIntegrationController;
use App\Http\Controllers\Api\V1\CourtCasePartyController;
use App\Http\Controllers\Api\V1\CourtController;
use App\Http\Controllers\Api\V1\CourtOrderController;
use App\Http\Controllers\Api\V1\CourtUpdatesDashboardController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\IntegrationConnectionController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\DocumentShareController;
use App\Http\Controllers\Api\V1\DocumentTemplateController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\FeeAgreementController;
use App\Http\Controllers\Api\V1\FeeEntryController;
use App\Http\Controllers\Api\V1\FinancialAdjustmentController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MatterExpenseController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ChamberRoleController;
use App\Http\Controllers\Api\V1\PdfExportController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\TeamMemberController;
use App\Http\Controllers\Api\V1\Platform\PlatformChamberController;
use App\Http\Controllers\Api\V1\Platform\PlatformDashboardController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HearingController;
use App\Http\Controllers\Api\V1\HearingPreparationController;
use App\Http\Controllers\Api\V1\HearingPreparationReportController;
use App\Http\Controllers\Api\V1\AI\AiSettingsController;
use App\Http\Controllers\Api\V1\AI\AiUsageController;
use App\Http\Controllers\Api\V1\AI\AiConversationController;
use App\Http\Controllers\Api\V1\AI\AiFeatureController;
use App\Http\Controllers\Api\V1\PracticeAnalyticsController;
use App\Http\Controllers\Api\V1\CourtDiaryController;
use App\Http\Controllers\Api\V1\TeamProductivityController;
use App\Http\Controllers\Api\V1\OpsHealthController;
use App\Http\Controllers\Api\V1\LegalDeadlineController;
use App\Http\Controllers\Api\V1\MyLegalDayController;
use App\Http\Controllers\Api\V1\MatterAssignmentController;
use App\Http\Controllers\Api\V1\MatterCategoryController;
use App\Http\Controllers\Api\V1\MatterController;
use App\Http\Controllers\Api\V1\MatterNoteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PartyController;
use App\Http\Controllers\Api\V1\PhysicalFileController;
use App\Http\Controllers\Api\V1\Portal\PortalDashboardController;
use App\Http\Controllers\Api\V1\Portal\PortalDocumentController;
use App\Http\Controllers\Api\V1\Portal\PortalHearingController;
use App\Http\Controllers\Api\V1\Portal\PortalInvoiceController;
use App\Http\Controllers\Api\V1\Portal\PortalMatterController;
use App\Http\Controllers\Api\V1\Portal\PortalMessageController;
use App\Http\Controllers\Api\V1\Portal\PortalProfileController;
use App\Http\Controllers\Api\V1\Portal\PortalUpdateController;
use App\Http\Controllers\Api\V1\TaskChecklistController;
use App\Http\Controllers\Api\V1\TaskCommentController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class);

    Route::prefix('auth')->group(function () {
        Route::post('login', [LoginController::class, 'store']);
        Route::post('forgot-password', [ForgotPasswordController::class, 'store']);
        Route::post('reset-password', [ResetPasswordController::class, 'store']);
        Route::post('two-factor/challenge', [TwoFactorChallengeController::class, 'store']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [LogoutController::class, 'destroy']);
            Route::get('me', MeController::class);

            Route::prefix('two-factor')->group(function () {
                Route::post('setup', [TwoFactorSetupController::class, 'store']);
                Route::post('confirm', [TwoFactorSetupController::class, 'confirm']);
                Route::get('status', [TwoFactorSetupController::class, 'status']);
                Route::delete('/', [TwoFactorManageController::class, 'destroy']);
                Route::post('recovery-codes', [TwoFactorManageController::class, 'regenerateRecoveryCodes']);
            });
        });
    });

    Route::middleware(['auth:sanctum', 'platform.admin'])->prefix('platform')->group(function () {
        Route::get('dashboard', PlatformDashboardController::class);
        Route::get('chambers', [PlatformChamberController::class, 'index']);
        Route::get('chambers/{chamber}', [PlatformChamberController::class, 'show']);
        Route::patch('chambers/{chamber}/status', [PlatformChamberController::class, 'updateStatus']);
    });

    Route::middleware(['auth:sanctum', 'user.active', 'chamber'])->group(function () {
        Route::get('settings/security', [ChamberSecuritySettingsController::class, 'show']);
        Route::patch('settings/security', [ChamberSecuritySettingsController::class, 'update']);

        Route::get('dashboard', DashboardController::class);
        Route::get('dashboard/analytics', PracticeAnalyticsController::class);
        Route::get('dashboard/court-updates', CourtUpdatesDashboardController::class);
        Route::get('ops/health', OpsHealthController::class);
        Route::get('hearings/diary', CourtDiaryController::class);
        Route::get('team/productivity', TeamProductivityController::class);

        Route::get('integrations/catalog', [IntegrationConnectionController::class, 'catalog']);
        Route::get('integrations', [IntegrationConnectionController::class, 'index']);
        Route::post('integrations', [IntegrationConnectionController::class, 'store']);
        Route::get('integrations/{integration}', [IntegrationConnectionController::class, 'show']);
        Route::patch('integrations/{integration}', [IntegrationConnectionController::class, 'update']);
        Route::post('integrations/{integration}/test', [IntegrationConnectionController::class, 'test']);
        Route::post('integrations/{integration}/enable', [IntegrationConnectionController::class, 'enable']);
        Route::post('integrations/{integration}/disable', [IntegrationConnectionController::class, 'disable']);
        Route::get('integrations/{integration}/logs', [IntegrationConnectionController::class, 'logs']);

        Route::get('search', SearchController::class);

        Route::get('team/members', [TeamMemberController::class, 'index']);

        Route::get('conflict-check', ConflictCheckController::class);
        Route::post('conflict-checks', [ConflictCheckStoreController::class, 'store']);

        Route::apiResource('clients', ClientController::class)
            ->except(['destroy'])
            ->names('api.clients');
        Route::post('clients/{client}/archive', [ClientController::class, 'archive']);

        Route::apiResource('matters', MatterController::class)
            ->except(['destroy'])
            ->names('api.matters');
        Route::post('matters/{matter}/archive', [MatterController::class, 'archive']);

        Route::get('matters/{matter}/assignments', [MatterAssignmentController::class, 'index']);
        Route::post('matters/{matter}/assignments', [MatterAssignmentController::class, 'store']);
        Route::delete('matters/{matter}/assignments/{assignment}', [MatterAssignmentController::class, 'destroy']);

        Route::get('matters/{matter}/notes', [MatterNoteController::class, 'index']);
        Route::post('matters/{matter}/notes', [MatterNoteController::class, 'store']);
        Route::delete('matters/{matter}/notes/{note}', [MatterNoteController::class, 'destroy']);

        Route::apiResource('court-cases', CourtCaseController::class)
            ->names('api.court-cases');
        Route::get('court-cases/{court_case}/parties', [CourtCasePartyController::class, 'index']);
        Route::post('court-cases/{court_case}/parties', [CourtCasePartyController::class, 'store']);
        Route::patch('court-cases/{court_case}/parties/{party}', [CourtCasePartyController::class, 'update']);
        Route::delete('court-cases/{court_case}/parties/{party}', [CourtCasePartyController::class, 'destroy']);

        Route::get('court-cases/{court_case}/external-links', [CourtCaseIntegrationController::class, 'links']);
        Route::post('court-cases/{court_case}/external-search', [CourtCaseIntegrationController::class, 'search']);
        Route::post('court-cases/{court_case}/external-links', [CourtCaseIntegrationController::class, 'link']);
        Route::delete('court-cases/{court_case}/external-links/{link}', [CourtCaseIntegrationController::class, 'unlink']);
        Route::post('court-cases/{court_case}/sync', [CourtCaseIntegrationController::class, 'sync']);
        Route::get('court-cases/{court_case}/sync-proposals', [CourtCaseIntegrationController::class, 'proposals']);
        Route::post('court-cases/{court_case}/sync-proposals/{proposal}/accept', [CourtCaseIntegrationController::class, 'acceptProposal']);
        Route::post('court-cases/{court_case}/sync-proposals/{proposal}/reject', [CourtCaseIntegrationController::class, 'rejectProposal']);
        Route::get('court-cases/{court_case}/sync-runs', [CourtCaseIntegrationController::class, 'syncRuns']);

        Route::get('courts', [CourtController::class, 'index']);
        Route::post('courts', [CourtController::class, 'store']);

        Route::get('parties', [PartyController::class, 'index']);
        Route::post('parties', [PartyController::class, 'store']);
        Route::get('parties/{party}', [PartyController::class, 'show']);

        Route::get('matter-categories', [MatterCategoryController::class, 'index']);
        Route::post('matter-categories', [MatterCategoryController::class, 'store']);

        Route::get('calendar/hearings', [CalendarController::class, 'hearings']);

        Route::get('my-legal-day', MyLegalDayController::class);

        Route::get('ai/settings', [AiSettingsController::class, 'show']);
        Route::patch('ai/settings', [AiSettingsController::class, 'update']);
        Route::post('ai/settings/test', [AiSettingsController::class, 'test']);
        Route::get('ai/usage', AiUsageController::class);
        Route::get('ai/conversations', [AiConversationController::class, 'index']);
        Route::post('ai/conversations', [AiConversationController::class, 'store']);
        Route::get('ai/conversations/{conversation}', [AiConversationController::class, 'show']);
        Route::post('ai/conversations/{conversation}/ask', [AiConversationController::class, 'ask']);
        Route::delete('ai/conversations/{conversation}', [AiConversationController::class, 'destroy']);
        Route::post('ai/court-orders/{courtOrder}/summarize', [AiFeatureController::class, 'summarizeOrder']);
        Route::post('ai/documents/{document}/analyze', [AiFeatureController::class, 'analyzeDocument']);
        Route::post('ai/drafts', [AiFeatureController::class, 'draft']);
        Route::get('ai/research/sources', [AiFeatureController::class, 'researchSources']);
        Route::post('ai/research/sources', [AiFeatureController::class, 'storeResearchSource']);
        Route::post('ai/research', [AiFeatureController::class, 'research']);
        Route::post('ai/hearings/{hearing}/brief', [AiFeatureController::class, 'hearingBrief']);
        Route::post('ai/hearings/{hearing}/checklist-suggestions', [AiFeatureController::class, 'hearingChecklistSuggestions']);
        Route::post('ai/hearings/{hearing}/confirm-task', [AiFeatureController::class, 'confirmHearingTask']);

        Route::get('hearing-preparation-templates', [HearingPreparationController::class, 'templates']);
        Route::get('reports/hearing-preparation-daily', [HearingPreparationReportController::class, 'daily']);
        Route::get('reports/hearing-preparation-workload', [HearingPreparationReportController::class, 'workload']);
        Route::get('reports/hearing-preparation/{hearing}', [HearingPreparationReportController::class, 'summary']);

        Route::get('hearings', [HearingController::class, 'index']);
        Route::post('hearings', [HearingController::class, 'store']);
        Route::get('hearings/{hearing}', [HearingController::class, 'show']);
        Route::patch('hearings/{hearing}', [HearingController::class, 'update']);
        Route::put('hearings/{hearing}', [HearingController::class, 'update']);
        Route::post('hearings/{hearing}/complete', [HearingController::class, 'complete']);

        Route::get('hearings/{hearing}/preparation', [HearingPreparationController::class, 'workspace']);
        Route::post('hearings/{hearing}/preparation/instantiate', [HearingPreparationController::class, 'instantiate']);
        Route::post('hearings/{hearing}/preparation/items', [HearingPreparationController::class, 'storeItem']);
        Route::patch('hearings/{hearing}/preparation/items/{item}', [HearingPreparationController::class, 'updateItem']);
        Route::post('hearings/{hearing}/preparation/confirm-ready', [HearingPreparationController::class, 'confirmReady']);
        Route::post('hearings/{hearing}/preparation/reopen', [HearingPreparationController::class, 'reopen']);
        Route::post('hearings/{hearing}/preparation/documents', [HearingPreparationController::class, 'linkDocument']);
        Route::patch('hearings/{hearing}/preparation/brief', [HearingPreparationController::class, 'updateBrief']);
        Route::post('hearings/{hearing}/preparation/client-update-draft', [HearingPreparationController::class, 'draftClientUpdate']);

        Route::get('cause-lists/daily-board', [CauseListController::class, 'dailyBoard']);
        Route::post('cause-lists/import', [CauseListController::class, 'import']);
        Route::post('cause-lists/import-preview', [CauseListController::class, 'importPreview']);
        Route::post('cause-lists/import-commit', [CauseListController::class, 'importCommit']);
        Route::apiResource('cause-lists', CauseListController::class)
            ->names('api.cause-lists');

        Route::post('cause-lists/{cause_list}/entries', [CauseListEntryController::class, 'store']);
        Route::patch('cause-list-entries/{cause_list_entry}', [CauseListEntryController::class, 'update']);
        Route::delete('cause-list-entries/{cause_list_entry}', [CauseListEntryController::class, 'destroy']);
        Route::post('cause-list-entries/{cause_list_entry}/match', [CauseListEntryController::class, 'match']);

        Route::get('tasks/my-tasks', [TaskController::class, 'myTasks']);
        Route::get('tasks/overdue', [TaskController::class, 'overdue']);
        Route::get('tasks/due-today', [TaskController::class, 'dueToday']);
        Route::post('tasks/{task}/reassign', [TaskController::class, 'reassign']);
        Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus']);
        Route::get('tasks', [TaskController::class, 'index']);
        Route::post('tasks', [TaskController::class, 'store']);
        Route::get('tasks/{task}', [TaskController::class, 'show']);
        Route::patch('tasks/{task}', [TaskController::class, 'update']);
        Route::put('tasks/{task}', [TaskController::class, 'update']);
        Route::delete('tasks/{task}', [TaskController::class, 'destroy']);

        Route::get('tasks/{task}/checklists', [TaskChecklistController::class, 'index']);
        Route::post('tasks/{task}/checklists', [TaskChecklistController::class, 'store']);
        Route::patch('tasks/{task}/checklists/{checklist}', [TaskChecklistController::class, 'update']);
        Route::delete('tasks/{task}/checklists/{checklist}', [TaskChecklistController::class, 'destroy']);

        Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index']);
        Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);
        Route::delete('tasks/{task}/comments/{comment}', [TaskCommentController::class, 'destroy']);

        Route::apiResource('legal-deadlines', LegalDeadlineController::class);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::apiResource('fee-agreements', FeeAgreementController::class);
        Route::apiResource('fee-entries', FeeEntryController::class);
        Route::apiResource('matter-expenses', MatterExpenseController::class);
        Route::apiResource('financial-adjustments', FinancialAdjustmentController::class)->only(['index', 'store', 'show']);

        Route::post('invoices/{invoice}/finalize', [InvoiceController::class, 'finalize']);
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void']);
        Route::apiResource('invoices', InvoiceController::class)->except(['destroy']);

        Route::post('payments/{payment}/allocate', [PaymentController::class, 'allocate']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'show']);

        Route::prefix('reports')->group(function () {
            Route::get('matters-summary', [ReportController::class, 'mattersSummary']);
            Route::get('cases-by-category', [ReportController::class, 'casesByCategory']);
            Route::get('cases-by-advocate', [ReportController::class, 'casesByAdvocate']);
            Route::get('upcoming-hearings', [ReportController::class, 'upcomingHearings']);
            Route::get('overdue-preparations', [ReportController::class, 'overduePreparations']);
            Route::get('task-completion', [ReportController::class, 'taskCompletion']);
            Route::get('fee-collections', [ReportController::class, 'feeCollections']);
            Route::get('outstanding-payments', [ReportController::class, 'outstandingPayments']);
            Route::get('client-wise-billing', [ReportController::class, 'clientWiseBilling']);
            Route::get('matter-expenses', [ReportController::class, 'matterExpenses']);
            Route::get('chamber-workload', [ReportController::class, 'chamberWorkload']);
            Route::get('inactive-matters', [ReportController::class, 'inactiveMatters']);
            Route::get('pending-tasks', [ReportController::class, 'pendingTasks']);
            Route::get('overdue-tasks', [ReportController::class, 'overdueTasks']);
            Route::get('adjournment-history', [ReportController::class, 'adjournmentHistory']);
            Route::get('invoice-register', [ReportController::class, 'invoiceRegister']);
            Route::get('monthly-income-summary', [ReportController::class, 'monthlyIncomeSummary']);
            Route::get('fee-collections/export', [ReportController::class, 'exportFeeCollectionsCsv']);
            Route::get('outstanding-payments/export', [ReportController::class, 'exportOutstandingPaymentsCsv']);
            Route::get('client-wise-billing/export', [ReportController::class, 'exportClientWiseBillingCsv']);
            Route::get('invoice-register/export', [ReportController::class, 'exportInvoiceRegisterCsv']);
            Route::get('export/pdf', [PdfExportController::class, 'legacyAlias']);
        });

        Route::prefix('exports/pdf')->group(function () {
            Route::get('case-summary', [PdfExportController::class, 'caseSummary']);
            Route::get('hearing-schedule', [PdfExportController::class, 'hearingSchedule']);
            Route::get('daily-cause-list', [PdfExportController::class, 'dailyCauseList']);
            Route::get('court-diary', [PdfExportController::class, 'courtDiary']);
            Route::get('client-statement', [PdfExportController::class, 'clientStatement']);
            Route::get('invoice', [PdfExportController::class, 'invoice']);
            Route::get('payment-receipt', [PdfExportController::class, 'paymentReceipt']);
            Route::get('matter-history', [PdfExportController::class, 'matterHistory']);
            Route::get('task-report', [PdfExportController::class, 'taskReport']);
            Route::get('hearing-summary', [PdfExportController::class, 'hearingSummary']);
            Route::get('generated-document', [PdfExportController::class, 'generatedDocument']);
        });

        Route::prefix('roles')->group(function () {
            Route::get('permissions', [ChamberRoleController::class, 'permissions']);
            Route::get('/', [ChamberRoleController::class, 'index']);
            Route::post('/', [ChamberRoleController::class, 'store']);
            Route::get('{role}', [ChamberRoleController::class, 'show']);
            Route::patch('{role}', [ChamberRoleController::class, 'update']);
            Route::delete('{role}', [ChamberRoleController::class, 'destroy']);
            Route::post('{role}/permissions', [ChamberRoleController::class, 'syncPermissions']);
        });

        Route::post('users/{user}/roles', [ChamberRoleController::class, 'assignUserRoles']);
        Route::get('users/{user}/effective-permissions', [ChamberRoleController::class, 'effectivePermissions']);

        Route::get('documents', [DocumentController::class, 'index']);
        Route::post('documents', [DocumentController::class, 'store']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::patch('documents/{document}', [DocumentController::class, 'update']);
        Route::put('documents/{document}', [DocumentController::class, 'update']);
        Route::post('documents/{document}/archive', [DocumentController::class, 'archive']);
        Route::post('documents/{document}/versions', [DocumentController::class, 'storeVersion']);
        Route::get('documents/{document}/download', [DocumentController::class, 'download']);
        Route::post('documents/{document}/rescan', [DocumentController::class, 'rescan']);
        Route::get('documents/{document}/preview', [DocumentController::class, 'preview']);
        Route::get('document-versions/{document_version}/download', [DocumentController::class, 'downloadVersion']);

        Route::get('documents/{document}/shares', [DocumentShareController::class, 'index']);
        Route::post('documents/{document}/shares', [DocumentShareController::class, 'store']);
        Route::delete('documents/{document}/shares/{share}', [DocumentShareController::class, 'destroy']);

        Route::get('document-templates', [DocumentTemplateController::class, 'index']);
        Route::post('document-templates', [DocumentTemplateController::class, 'store']);
        Route::get('document-templates/{document_template}', [DocumentTemplateController::class, 'show']);
        Route::patch('document-templates/{document_template}', [DocumentTemplateController::class, 'update']);
        Route::put('document-templates/{document_template}', [DocumentTemplateController::class, 'update']);
        Route::delete('document-templates/{document_template}', [DocumentTemplateController::class, 'destroy']);
        Route::post('document-templates/{document_template}/preview', [DocumentTemplateController::class, 'preview']);
        Route::post('document-templates/{document_template}/generate', [DocumentTemplateController::class, 'generate']);

        Route::get('generated-documents', [GeneratedDocumentController::class, 'index']);
        Route::get('generated-documents/{generated_document}', [GeneratedDocumentController::class, 'show']);
        Route::patch('generated-documents/{generated_document}', [GeneratedDocumentController::class, 'update']);
        Route::put('generated-documents/{generated_document}', [GeneratedDocumentController::class, 'update']);

        Route::apiResource('court-orders', CourtOrderController::class);

        Route::get('physical-files', [PhysicalFileController::class, 'index']);
        Route::post('physical-files', [PhysicalFileController::class, 'store']);
        Route::get('physical-files/{physical_file}', [PhysicalFileController::class, 'show']);
        Route::patch('physical-files/{physical_file}', [PhysicalFileController::class, 'update']);
        Route::post('physical-files/{physical_file}/movements', [PhysicalFileController::class, 'storeMovement']);

        Route::get('invitations', [InvitationController::class, 'index']);
        Route::post('invitations', [InvitationController::class, 'store']);
        Route::post('invitations/{invitation}/revoke', [InvitationController::class, 'revoke']);

        Route::get('client-updates', [ClientUpdateController::class, 'index']);
        Route::post('client-updates', [ClientUpdateController::class, 'store']);
        Route::post('client-updates/{client_update}/approve', [ClientUpdateController::class, 'approve']);

        Route::get('client-messages', [ClientMessageController::class, 'index']);
        Route::post('client-messages', [ClientMessageController::class, 'store']);
    });

    Route::prefix('portal')->middleware(['auth:sanctum', 'user.active', 'chamber', 'client.portal'])->group(function () {
        Route::get('dashboard', PortalDashboardController::class);
        Route::get('matters', [PortalMatterController::class, 'index']);
        Route::get('matters/{matter}', [PortalMatterController::class, 'show']);
        Route::get('hearings', [PortalHearingController::class, 'index']);
        Route::get('documents', [PortalDocumentController::class, 'index']);
        Route::get('documents/{document}/download', [PortalDocumentController::class, 'download']);
        Route::post('documents/upload', [PortalDocumentController::class, 'uploadRequested']);
        Route::get('updates', [PortalUpdateController::class, 'index']);
        Route::get('messages', [PortalMessageController::class, 'index']);
        Route::post('messages', [PortalMessageController::class, 'store']);
        Route::get('invoices', [PortalInvoiceController::class, 'index']);
        Route::get('profile', [PortalProfileController::class, 'show']);
        Route::patch('profile', [PortalProfileController::class, 'update']);
    });
});