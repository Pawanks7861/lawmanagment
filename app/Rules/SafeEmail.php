<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Mitigation for CVE-2026-48019 / GHSA-5vg9-5847-vvmq (CRLF in default email rule).
 * Laravel 11 has no upstream patch; this is an application-level control, not a vendor fix.
 */
class SafeEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Let `required` / `nullable` decide emptiness; only validate present values.
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail('The :attribute must be a valid email address.');

            return;
        }

        if (preg_match('/[\r\n\0]/', $value) === 1) {
            $fail('The :attribute contains invalid control characters.');

            return;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $fail('The :attribute must be a valid email address.');
        }
    }
}
