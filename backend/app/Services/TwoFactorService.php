<?php

namespace App\Services;

use App\Domain\Auth\Enums\TwoFactorEnrollmentPhase;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_MINUTES = 15;

    private const RECOVERY_CODE_COUNT = 8;

    private const APP_NAME = 'Advocate Suite';

    public function __construct(private readonly Google2FA $google2fa) {}

    /** Global kill-switch for Advocate Suite (config/features.php). */
    public function systemEnabled(): bool
    {
        return (bool) config('features.two_factor', false);
    }

    public function assertSystemEnabled(): void
    {
        if ($this->systemEnabled()) {
            return;
        }

        throw ValidationException::withMessages([
            'two_factor' => ['Two-factor authentication is disabled for this deployment.'],
        ]);
    }

    /**
     * @return array{secret: string, otpauth_url: string, qr_code_svg: string}
     */
    public function beginSetup(User $user): array
    {
        $this->assertSystemEnabled();

        $phase = $user->enrollmentPhase();
        if ($phase === TwoFactorEnrollmentPhase::Enabled) {
            throw ValidationException::withMessages([
                'two_factor' => ['Two-factor authentication is already enabled.'],
            ]);
        }

        $plainSecret = $this->google2fa->generateSecretKey();
        $user->two_factor_secret = Crypt::encryptString($plainSecret);
        $user->two_factor_recovery_codes = null;
        $user->save();

        $otpauthUrl = $this->google2fa->getQRCodeUrl(
            self::APP_NAME,
            $user->email,
            $plainSecret
        );

        return [
            'secret' => $plainSecret,
            'otpauth_url' => $otpauthUrl,
            'qr_code_svg' => $this->renderQrSvg($otpauthUrl),
        ];
    }

    /**
     * @return array{recovery_codes: string[]}
     */
    public function confirmSetup(User $user, string $code): array
    {
        $this->assertSystemEnabled();

        if ($user->enrollmentPhase() !== TwoFactorEnrollmentPhase::PendingSetup) {
            throw ValidationException::withMessages([
                'code' => ['Start two-factor setup before confirming.'],
            ]);
        }

        $secret = $this->decryptSecret($user);

        if (! $this->google2fa->verifyKey($secret, $code)) {
            throw ValidationException::withMessages([
                'code' => ['The authentication code is invalid.'],
            ]);
        }

        $plainCodes = $this->generateRecoveryCodes();
        $user->two_factor_recovery_codes = Crypt::encryptString(json_encode(
            $this->hashRecoveryCodes($plainCodes),
            JSON_THROW_ON_ERROR
        ));
        $user->two_factor_confirmed_at = now();
        $user->two_factor_failed_attempts = 0;
        $user->two_factor_locked_until = null;
        $user->save();

        return ['recovery_codes' => $plainCodes];
    }

    public function disable(User $user, ?string $password = null, ?string $code = null): void
    {
        if ($user->enrollmentPhase() !== TwoFactorEnrollmentPhase::Enabled) {
            throw ValidationException::withMessages([
                'two_factor' => ['Two-factor authentication is not enabled.'],
            ]);
        }

        $verified = false;

        if ($password !== null && $password !== '' && Hash::check($password, $user->password)) {
            $verified = true;
        }

        if (! $verified && $code !== null && $code !== '') {
            if ($this->verifyTotp($user, $code)) {
                $verified = true;
            } elseif ($this->consumeRecoveryCode($user, $code)) {
                $verified = true;
            }
        }

        if (! $verified) {
            throw ValidationException::withMessages([
                'password' => ['A valid password or authentication code is required.'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();
    }

    /**
     * @return array{recovery_codes: string[]}
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $this->assertSystemEnabled();

        if ($user->enrollmentPhase() !== TwoFactorEnrollmentPhase::Enabled) {
            throw ValidationException::withMessages([
                'two_factor' => ['Two-factor authentication is not enabled.'],
            ]);
        }

        $plainCodes = $this->generateRecoveryCodes();
        $user->two_factor_recovery_codes = Crypt::encryptString(json_encode(
            $this->hashRecoveryCodes($plainCodes),
            JSON_THROW_ON_ERROR
        ));
        $user->save();

        return ['recovery_codes' => $plainCodes];
    }

    public function verifyLoginChallenge(User $user, ?string $code = null, ?string $recoveryCode = null): void
    {
        $this->assertSystemEnabled();

        $this->ensureNotLocked($user);

        $verified = false;

        if ($code !== null && $code !== '') {
            if ($this->verifyTotp($user, $code)) {
                $verified = true;
            }
        }

        if (! $verified && $recoveryCode !== null && $recoveryCode !== '') {
            if ($this->consumeRecoveryCode($user, $recoveryCode)) {
                $verified = true;
            }
        }

        if (! $verified) {
            $this->recordFailedAttempt($user);

            throw ValidationException::withMessages([
                'code' => ['The authentication code is invalid.'],
            ]);
        }

        $user->forceFill([
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();
    }

    public function isEnabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null;
    }

    public function enrollmentPhase(User $user): TwoFactorEnrollmentPhase
    {
        return $user->enrollmentPhase();
    }

    private function verifyTotp(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null) {
            return false;
        }

        try {
            $secret = $this->decryptSecret($user);
        } catch (\Throwable) {
            return false;
        }

        return $this->google2fa->verifyKey($secret, $code);
    }

    private function consumeRecoveryCode(User $user, string $plainCode): bool
    {
        $hashes = $this->recoveryCodeHashes($user);

        if ($hashes === []) {
            return false;
        }

        $normalized = $this->normalizeRecoveryCode($plainCode);

        foreach ($hashes as $index => $hash) {
            if (Hash::check($normalized, $hash) || Hash::check($plainCode, $hash)) {
                unset($hashes[$index]);
                $user->two_factor_recovery_codes = Crypt::encryptString(json_encode(
                    array_values($hashes),
                    JSON_THROW_ON_ERROR
                ));
                $user->save();

                return true;
            }
        }

        return false;
    }

    /**
     * @return string[]
     */
    private function recoveryCodeHashes(User $user): array
    {
        if ($user->two_factor_recovery_codes === null) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? array_values($decoded) : [];
    }

    private function decryptSecret(User $user): string
    {
        return Crypt::decryptString($user->two_factor_secret);
    }

    /**
     * @return string[]
     */
    private function generateRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = strtoupper(Str::random(4).'-'.Str::random(4));
        }

        return $codes;
    }

    /**
     * @param  string[]  $plainCodes
     * @return string[]
     */
    private function hashRecoveryCodes(array $plainCodes): array
    {
        return array_map(
            fn (string $code) => Hash::make($this->normalizeRecoveryCode($code)),
            $plainCodes
        );
    }

    private function normalizeRecoveryCode(string $code): string
    {
        return strtoupper(str_replace([' ', '-'], '', $code));
    }

    private function ensureNotLocked(User $user): void
    {
        if ($user->two_factor_locked_until !== null && $user->two_factor_locked_until->isFuture()) {
            throw ValidationException::withMessages([
                'code' => ['Too many failed attempts. Try again later.'],
            ]);
        }

        if ($user->two_factor_locked_until !== null && $user->two_factor_locked_until->isPast()) {
            $user->forceFill([
                'two_factor_locked_until' => null,
                'two_factor_failed_attempts' => 0,
            ])->save();
        }
    }

    private function recordFailedAttempt(User $user): void
    {
        $attempts = (int) $user->two_factor_failed_attempts + 1;
        $attributes = ['two_factor_failed_attempts' => $attempts];

        if ($attempts >= self::MAX_ATTEMPTS) {
            $attributes['two_factor_locked_until'] = now()->addMinutes(self::LOCK_MINUTES);
        }

        $user->forceFill($attributes)->save();
    }

    private function renderQrSvg(string $content): string
    {
        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle(192),
                new SvgImageBackEnd()
            )
        );

        return $writer->writeString($content);
    }
}