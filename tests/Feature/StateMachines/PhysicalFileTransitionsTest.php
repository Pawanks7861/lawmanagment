<?php

namespace Tests\Feature\StateMachines;

use App\Domain\Document\Services\PhysicalFileTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\Chamber;
use App\Models\PhysicalFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhysicalFileTransitionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_checkout_twice(): void
    {
        $chamber = Chamber::create(['name' => 'PF SM', 'slug' => 'pf-sm', 'is_active' => true]);

        $file = PhysicalFile::withoutGlobalScopes()->create([
            'chamber_id' => $chamber->id,
            'file_reference' => 'PF-001',
            'location' => 'Cabinet A',
            'status' => 'in_office',
        ]);

        $service = app(PhysicalFileTransitionService::class);
        $context = new TransitionContext(userId: null, source: 'test');

        $service->checkout($file->fresh(), $context);

        $this->expectException(ValidationException::class);
        $service->checkout($file->fresh(), $context);
    }
}