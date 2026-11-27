<?php

namespace Tests\Feature\StateMachines;

use App\Domain\Document\Services\DocumentScanTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Exceptions\InvalidStateTransitionException;
use App\Models\Chamber;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentScanTransitionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_cannot_enter_scanning_without_rescan_queue(): void
    {
        $chamber = Chamber::create(['name' => 'Doc SM', 'slug' => 'doc-sm', 'is_active' => true]);
        $document = Document::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'title' => 'Doc',
            'category' => 'pleading',
            'document_type' => 'pleading',
            'file_path' => 'x.pdf',
            'scan_status' => 'clean',
        ]);

        $service = app(DocumentScanTransitionService::class);

        $this->expectException(InvalidStateTransitionException::class);
        $service->markScanning($document, null, new TransitionContext(source: 'test'));
    }
}