<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Models\AppNotification;
use App\Domain\Team\Enums\ChamberMemberStatus;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\FeeAgreement;
use App\Models\FeeEntry;
use App\Models\GeneratedDocument;
use App\Models\Hearing;
use App\Models\IntegrationConnection;
use App\Models\Invoice;
use App\Models\Matter;
use App\Models\MatterExpense;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModulePagesController extends Controller
{
    private function chamberId(): int
    {
        return (int) app('current_chamber_id');
    }

    public function clientEdit(Client $client): Response
    {
        $this->authorize('update', $client);

        return Inertia::render('Clients/Edit', [
            'client' => $client->only([
                'id', 'name', 'client_number', 'client_type', 'contact_person',
                'mobile', 'email', 'city', 'state', 'notes', 'onboarding_status',
            ]),
        ]);
    }

    public function courtCaseCreate(): Response
    {
        return Inertia::render('CourtCases/Create', [
            'matters' => Matter::forChamber($this->chamberId())
                ->orderBy('title')
                ->limit(200)
                ->get(['id', 'title', 'matter_number']),
        ]);
    }

    public function hearingsCalendar(Request $request): Response
    {
        $this->authorize('viewAny', Hearing::class);

        $month = $request->date('month') ?? now();

        $hearings = Hearing::forChamber($this->chamberId())
            ->with(['matter:id,title,matter_number'])
            ->whereBetween('scheduled_at', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ])
            ->orderBy('scheduled_at')
            ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'courtroom']);

        return Inertia::render('Hearings/Calendar', [
            'month' => $month->format('Y-m'),
            'hearings' => $hearings,
        ]);
    }

    public function hearingShow(Hearing $hearing): Response
    {
        $this->authorize('view', $hearing);
        $hearing->load(['matter:id,title,matter_number']);

        return Inertia::render('Hearings/Show', [
            'hearing' => [
                'id' => $hearing->id,
                'scheduled_at' => $hearing->scheduled_at?->toIso8601String(),
                'hearing_type' => $hearing->hearing_type,
                'status' => $hearing->status,
                'courtroom' => $hearing->courtroom,
                'bench' => $hearing->bench,
                'notes' => $hearing->notes,
                'matter' => $hearing->matter?->only(['id', 'title', 'matter_number']),
            ],
        ]);
    }

    public function myLegalDay(Request $request): Response
    {
        $chamberId = $this->chamberId();
        $day = $request->date('date') ?? now();

        return Inertia::render('MyLegalDay/Index', [
            'date' => $day->toDateString(),
            'hearings' => Hearing::forChamber($chamberId)
                ->with(['matter:id,title,matter_number'])
                ->whereDate('scheduled_at', $day->toDateString())
                ->orderBy('scheduled_at')
                ->get(['id', 'matter_id', 'scheduled_at', 'hearing_type', 'status', 'courtroom']),
            'tasks' => Task::forChamber($chamberId)
                ->whereIn('status', ['pending', 'todo', 'in_progress'])
                ->orderBy('due_date')
                ->limit(50)
                ->get(['id', 'title', 'status', 'priority', 'due_date']),
            'counts' => [
                'hearings' => Hearing::forChamber($chamberId)->whereDate('scheduled_at', $day->toDateString())->count(),
                'tasks' => Task::forChamber($chamberId)->whereIn('status', ['pending', 'todo', 'in_progress'])->count(),
                'clients' => Client::forChamber($chamberId)->count(),
                'matters' => Matter::forChamber($chamberId)->whereNotIn('status', ['closed', 'archived'])->count(),
            ],
        ]);
    }

    public function causeListCreate(): Response
    {
        return Inertia::render('CauseLists/Create');
    }

    public function documentTemplates(): Response
    {
        $this->authorize('viewAny', Document::class);

        return Inertia::render('Documents/Templates', [
            'templates' => DocumentTemplate::forChamber($this->chamberId())
                ->latest()
                ->limit(100)
                ->get(['id', 'name', 'template_type', 'is_active', 'updated_at']),
        ]);
    }

    public function documentsGenerated(): Response
    {
        $this->authorize('viewAny', Document::class);

        return Inertia::render('Documents/Generated', [
            'documents' => GeneratedDocument::forChamber($this->chamberId())
                ->latest()
                ->limit(100)
                ->get(['id', 'title', 'status', 'created_at']),
        ]);
    }

    public function documentsAiDrafting(): Response
    {
        $this->authorize('viewAny', Document::class);

        return Inertia::render('Documents/AiDrafting');
    }

    public function documentShow(Document $document): Response
    {
        $this->authorize('view', $document);

        return Inertia::render('Documents/Show', [
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'original_filename' => $document->original_filename,
                'mime_type' => $document->mime_type,
                'category' => $document->category,
                'document_type' => $document->document_type,
                'scan_status' => $document->scan_status,
                'created_at' => $document->created_at,
            ],
        ]);
    }

    public function taskShow(Task $task): Response
    {
        $this->authorize('view', $task);
        $task->load(['matter:id,title,matter_number']);

        return Inertia::render('Tasks/Show', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'matter' => $task->matter?->only(['id', 'title', 'matter_number']),
            ],
        ]);
    }

    public function feesHub(): Response
    {
        $chamberId = $this->chamberId();

        return Inertia::render('Fees/Index', [
            'counts' => [
                'entries' => FeeEntry::forChamber($chamberId)->count(),
                'agreements' => FeeAgreement::forChamber($chamberId)->count(),
                'invoices' => Invoice::forChamber($chamberId)->count(),
                'expenses' => MatterExpense::forChamber($chamberId)->count(),
            ],
        ]);
    }

    public function feeEntries(): Response
    {
        return Inertia::render('Fees/Entries', [
            'entries' => FeeEntry::forChamber($this->chamberId())
                ->with(['matter:id,title,matter_number'])
                ->latest('entry_date')
                ->limit(100)
                ->get(['id', 'matter_id', 'description', 'amount', 'entry_date']),
        ]);
    }

    public function feeAgreements(): Response
    {
        return Inertia::render('Fees/Agreements', [
            'agreements' => FeeAgreement::forChamber($this->chamberId())
                ->with(['matter:id,title,matter_number'])
                ->latest()
                ->limit(100)
                ->get(['id', 'matter_id', 'title', 'status', 'amount', 'agreement_type', 'created_at']),
        ]);
    }

    public function feeExpenses(): Response
    {
        return Inertia::render('Fees/Expenses', [
            'expenses' => MatterExpense::forChamber($this->chamberId())
                ->with(['matter:id,title,matter_number'])
                ->latest()
                ->limit(100)
                ->get(['id', 'matter_id', 'description', 'amount', 'expense_date', 'category']),
        ]);
    }

    public function invoiceCreate(): Response
    {
        $this->authorize('viewAny', Invoice::class);

        return Inertia::render('Fees/InvoiceCreate', [
            'matters' => Matter::forChamber($this->chamberId())
                ->orderBy('title')
                ->limit(200)
                ->get(['id', 'title', 'matter_number']),
            'clients' => Client::forChamber($this->chamberId())
                ->orderBy('name')
                ->limit(200)
                ->get(['id', 'name', 'client_number']),
        ]);
    }

    public function invoiceShow(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);
        $invoice->load(['client:id,name', 'matter:id,title,matter_number']);

        return Inertia::render('Fees/InvoiceShow', [
            'invoice' => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'status' => $invoice->status,
                'total_amount' => $invoice->total_amount,
                'outstanding_amount' => $invoice->outstanding_amount,
                'invoice_date' => $invoice->invoice_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'client' => $invoice->client?->only(['id', 'name']),
                'matter' => $invoice->matter?->only(['id', 'title', 'matter_number']),
            ],
        ]);
    }

    public function teamWorkload(): Response
    {
        $chamberId = $this->chamberId();

        $members = ChamberMember::query()
            ->where('chamber_id', $chamberId)
            ->where('status', ChamberMemberStatus::Active)
            ->with('user:id,name,email')
            ->get()
            ->map(function (ChamberMember $member) use ($chamberId) {
                $userId = $member->user_id;

                return [
                    'id' => $userId,
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                    'designation' => $member->designation,
                    'open_tasks_count' => Task::forChamber($chamberId)
                        ->where('assigned_to', $userId)
                        ->whereIn('status', ['pending', 'todo', 'in_progress'])
                        ->count(),
                ];
            });

        return Inertia::render('Team/Workload', [
            'members' => $members,
        ]);
    }

    public function aiAssistant(): Response
    {
        return Inertia::render('Ai/Index', [
            'conversations' => AiConversation::forChamber($this->chamberId())
                ->latest()
                ->limit(20)
                ->get(['id', 'title', 'updated_at']),
        ]);
    }

    public function aiResearch(): Response
    {
        return Inertia::render('Ai/Research');
    }

    public function notifications(Request $request): Response
    {
        $user = $request->user();

        $notifications = AppNotification::query()
            ->where('chamber_id', $this->chamberId())
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->latest()
            ->limit(100)
            ->get(['id', 'type', 'data', 'read_at', 'created_at'])
            ->map(fn (AppNotification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->data['title'] ?? $n->type,
                'body' => $n->data['body'] ?? $n->data['message'] ?? null,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
        ]);
    }

    public function settingsIntegrations(): Response
    {
        return Inertia::render('Settings/Integrations', [
            'integrations' => IntegrationConnection::forChamber($this->chamberId())
                ->latest()
                ->get(['id', 'provider', 'name', 'status', 'last_synced_at', 'updated_at']),
        ]);
    }

    public function settingsAi(): Response
    {
        $setting = AiSetting::forChamber($this->chamberId())->first();

        return Inertia::render('Settings/Ai', [
            'settings' => $setting ? [
                'id' => $setting->id,
                'provider' => $setting->provider,
                'model' => $setting->model,
                'enabled' => $setting->enabled,
                'monthly_request_limit' => $setting->monthly_request_limit,
            ] : [
                'provider' => null,
                'model' => null,
                'enabled' => false,
                'monthly_request_limit' => null,
            ],
        ]);
    }

    public function settingsSecurity(): Response
    {
        return Inertia::render('Settings/Security');
    }
}
