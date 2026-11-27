<?php

namespace App\Providers;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Defense-in-depth for CVE-2026-48019: refuse outbound mail to CRLF-tainted addresses.
 * Application mitigation until an approved Laravel 12.60+ / 13.10+ upgrade.
 */
class MailSecurityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(MessageSending::class, function (MessageSending $event): void {
            $message = $event->message;
            if (! $message instanceof Email) {
                return;
            }

            $addresses = array_merge(
                $message->getTo(),
                $message->getCc(),
                $message->getBcc(),
                $message->getFrom(),
                $message->getReplyTo()
            );

            foreach ($addresses as $address) {
                if (! $address instanceof Address) {
                    continue;
                }
                foreach ([$address->getAddress(), $address->getName()] as $value) {
                    if ($value !== '' && preg_match('/[\r\n\0]/', $value) === 1) {
                        throw new \RuntimeException(
                            'Outbound mail blocked: address or name contains control characters (CRLF mitigation).'
                        );
                    }
                }
            }
        });
    }
}
