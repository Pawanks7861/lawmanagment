<?php

namespace App\Services;

use App\Models\CourtCase;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Matter;
use App\Models\User;
use App\Support\DocumentCategories;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class GenerateDocumentService
{
    /**
     * @param  array<string, mixed>|null  $overrides
     * @return array<string, string>
     */
    public function buildContext(Matter $matter, User $advocate, ?array $overrides = [], ?int $courtCaseId = null): array
    {
        $matter->loadMissing(['client', 'assignedAdvocate', 'matterParties.party', 'courtCases.court']);

        $case = $this->resolveCourtCase($matter, $courtCaseId);
        $opposing = $matter->matterParties
            ->first(fn ($row) => in_array(strtolower((string) ($row->side ?? '')), ['opposite', 'opposing', 'respondent', 'defendant'], true))
            ?? $matter->matterParties->first();

        $base = [
            'client_name' => $matter->client?->name ?? '',
            'matter_number' => $matter->matter_number ?? '',
            'case_number' => $case?->case_number ?? '',
            'court_name' => $case?->court?->name ?? '',
            'opposing_party' => $opposing?->party?->name ?? '',
            'advocate_name' => $matter->assignedAdvocate?->name ?: $advocate->name,
            'document_date' => Carbon::now()->format('d F Y'),
        ];

        $merged = array_merge($base, array_map(
            static fn ($value) => is_scalar($value) || $value === null ? (string) ($value ?? '') : '',
            $overrides ?? []
        ));

        return array_map(static fn ($value) => trim((string) $value), $merged);
    }

    public function render(string $templateBody, array $context): string
    {
        $output = $templateBody;

        foreach ($context as $key => $value) {
            $output = str_replace('{{'.$key.'}}', (string) $value, $output);
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>|null  $overrides
     * @return array<string, mixed>
     */
    public function preview(
        DocumentTemplate $template,
        Matter $matter,
        User $advocate,
        ?array $overrides = [],
        ?int $courtCaseId = null,
    ): array {
        $this->assertTemplateBody($template);

        $context = $this->buildContext($matter, $advocate, $overrides, $courtCaseId);
        $body = $this->render($template->body ?? '', $context);
        $missing = $this->missingRequiredPlaceholders($template, $context);

        return [
            'title' => $template->name,
            'body' => $body,
            'context' => $context,
            'missing_placeholders' => $missing,
            'court_cases' => $matter->courtCases->map(fn (CourtCase $case) => [
                'id' => $case->id,
                'case_number' => $case->case_number,
                'title' => $case->title,
                'court_name' => $case->court?->name,
            ])->values()->all(),
            'selected_court_case_id' => $courtCaseId ?? ($matter->courtCases->count() === 1 ? $matter->courtCases->first()?->id : null),
            'template_disclaimer' => DocumentCategories::TEMPLATE_DISCLAIMER,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $overrides
     */
    public function saveDraft(
        DocumentTemplate $template,
        Matter $matter,
        User $advocate,
        ?array $overrides = null,
        ?string $title = null,
        ?int $courtCaseId = null,
        ?string $idempotencyKey = null,
    ): GeneratedDocument {
        $this->assertTemplateBody($template);

        if ($idempotencyKey) {
            $existing = GeneratedDocument::query()
                ->where('document_template_id', $template->id)
                ->where('matter_id', $matter->id)
                ->where('generated_by', $advocate->id)
                ->where('status', 'draft')
                ->where('context->idempotency_key', $idempotencyKey)
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $preview = $this->preview($template, $matter, $advocate, $overrides ?? [], $courtCaseId);
        $context = $preview['context'];
        if ($idempotencyKey) {
            $context['idempotency_key'] = $idempotencyKey;
        }

        return GeneratedDocument::create([
            'chamber_id' => $matter->chamber_id,
            'document_template_id' => $template->id,
            'matter_id' => $matter->id,
            'title' => $title ?: $preview['title'],
            'status' => 'draft',
            'body' => $preview['body'],
            'context' => $context,
            'generated_by' => $advocate->id,
        ]);
    }

    public function updateDraftContent(GeneratedDocument $document, string $title, string $body): GeneratedDocument
    {
        $status = $document->status instanceof \BackedEnum
            ? $document->status->value
            : (string) $document->status;

        if ($status !== 'draft') {
            throw ValidationException::withMessages([
                'body' => 'Only draft documents can be edited.',
            ]);
        }

        $document->update([
            'title' => $title,
            'body' => $body,
        ]);

        return $document->fresh(['matter.client', 'template', 'generator']);
    }

    private function resolveCourtCase(Matter $matter, ?int $courtCaseId): ?CourtCase
    {
        $cases = $matter->courtCases;

        if ($courtCaseId) {
            $case = $cases->firstWhere('id', $courtCaseId);
            if (! $case) {
                throw ValidationException::withMessages([
                    'court_case_id' => 'Selected court case does not belong to this matter.',
                ]);
            }

            return $case;
        }

        if ($cases->count() === 1) {
            return $cases->first();
        }

        // Multiple cases without an explicit selection: leave case fields blank.
        return null;
    }

    private function assertTemplateBody(DocumentTemplate $template): void
    {
        if (! filled(trim((string) $template->body))) {
            throw ValidationException::withMessages([
                'body' => 'This template has no document body. Add template content before generating a draft.',
            ]);
        }
    }

    /**
     * @param  array<string, string>  $context
     * @return list<string>
     */
    private function missingRequiredPlaceholders(DocumentTemplate $template, array $context): array
    {
        $variables = is_array($template->variables) ? $template->variables : [];
        $missing = [];

        foreach ($variables as $variable) {
            $key = (string) $variable;
            if (! array_key_exists($key, $context) || trim((string) $context[$key]) === '') {
                $missing[] = $key;
            }
        }

        return $missing;
    }
}
