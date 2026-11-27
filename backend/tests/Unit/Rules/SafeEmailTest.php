<?php

namespace Tests\Unit\Rules;

use App\Rules\SafeEmail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafeEmailTest extends TestCase
{
    public static function validEmails(): array
    {
        return [
            ['user@example.com'],
            ['advocate.name+tag@chamber.example'],
        ];
    }

    public static function invalidEmails(): array
    {
        return [
            ["evil@example.com\r\nBcc: victim@example.com"],
            ["evil@example.com\nCc: victim@example.com"],
            ["evil@example.com\0hidden"],
            ['not-an-email'],
            ['@missing-local.com'],
        ];
    }

    #[DataProvider('validEmails')]
    public function test_accepts_valid_emails(string $email): void
    {
        $failed = false;
        (new SafeEmail)->validate('email', $email, function () use (&$failed): void {
            $failed = true;
        });

        $this->assertFalse($failed);
    }

    #[DataProvider('invalidEmails')]
    public function test_rejects_crlf_null_and_invalid(string $email): void
    {
        $failed = false;
        (new SafeEmail)->validate('email', $email, function () use (&$failed): void {
            $failed = true;
        });

        $this->assertTrue($failed);
    }

    public function test_skips_empty_for_nullable(): void
    {
        $failed = false;
        (new SafeEmail)->validate('email', null, function () use (&$failed): void {
            $failed = true;
        });
        (new SafeEmail)->validate('email', '', function () use (&$failed): void {
            $failed = true;
        });

        $this->assertFalse($failed);
    }
}
