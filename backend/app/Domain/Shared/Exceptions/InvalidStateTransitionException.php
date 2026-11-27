<?php

namespace App\Domain\Shared\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidStateTransitionException extends Exception
{
    /**
     * @param  string[]  $allowedNext
     */
    public function __construct(
        public readonly string $current,
        public readonly string $target,
        public readonly string $entity,
        public readonly array $allowedNext = [],
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            'Cannot transition %s from "%s" to "%s".',
            $entity,
            $current,
            $target
        ));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => 'invalid_state_transition',
            'entity' => $this->entity,
            'current' => $this->current,
            'target' => $this->target,
            'allowed_next' => $this->allowedNext,
        ], 409);
    }
}