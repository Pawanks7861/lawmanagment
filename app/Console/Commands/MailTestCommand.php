<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MailTestCommand extends Command
{
    protected $signature = 'mail:test {to : Destination email for SMTP proof}';

    protected $description = 'Send a non-confidential SMTP diagnostic message (does not prove inbox delivery alone)';

    public function handle(): int
    {
        $to = $this->argument('to');
        $mailer = config('mail.default');

        if ($mailer === 'log' || $mailer === 'array') {
            $this->warn("Current MAIL_MAILER={$mailer}. Connection may succeed without real SMTP delivery.");
        }

        try {
            Mail::raw(
                "Advocate Suite SMTP diagnostic.\nTime: ".now()->toIso8601String()."\nThis message contains no client matter content.",
                function ($message) use ($to) {
                    $message->to($to)->subject('Advocate Suite — SMTP diagnostic');
                }
            );
        } catch (\Throwable $e) {
            $this->error('Mail send failed: '.$e->getMessage());
            Log::error('mail.test.failed', ['error' => $e->getMessage()]);

            return self::FAILURE;
        }

        $this->info("Mailer accepted message for {$to} via [{$mailer}].");
        $this->line('Confirm the message in the destination mailbox before claiming inbox delivery.');
        Log::info('mail.test.accepted', ['to' => $to, 'mailer' => $mailer]);

        return self::SUCCESS;
    }
}
