<?php

namespace Tests\Feature\Auth;

use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\ChamberSetting;
use App\Models\User;
use App\Services\TwoFactorService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->google2fa = app(Google2FA::class);
    }

    private function statefulJson()
    {
        return $this->withSession([])
            ->withHeaders([
                'Origin' => 'http://localhost:3000',
                'Referer' => 'http://localhost:3000',
            ]);
    }

    public function test_user_can_setup_and_confirm_two_factor(): void
    {
        $user = $this->createChamberUser();

        Sanctum::actingAs($user, ['*']);

        $setup = $this->postJson('/api/v1/auth/two-factor/setup');
        $setup->assertOk()
            ->assertJsonStructure(['otpauth_url', 'qr_code_svg', 'secret']);

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertNotEquals($setup->json('secret'), $user->two_factor_secret);

        $code = $this->google2fa->getCurrentOtp($setup->json('secret'));

        $confirm = $this->postJson('/api/v1/auth/two-factor/confirm', ['code' => $code]);
        $confirm->assertOk()
            ->assertJsonCount(8, 'recovery_codes');

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertNotNull($user->two_factor_recovery_codes);
    }

    public function test_login_challenge_success_and_failure(): void
    {
        $user = $this->enableTwoFactorForUser($this->createChamberUser());

        $this->statefulJson()->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ])->assertOk()
            ->assertJsonPath('two_factor_required', true);

        $this->assertGuest();

        $this->statefulJson()->postJson('/api/v1/auth/two-factor/challenge', ['code' => '000000'])
            ->assertStatus(422);

        $this->assertGuest();

        $secret = Crypt::decryptString($user->fresh()->two_factor_secret);
        $code = $this->google2fa->getCurrentOtp($secret);

        $challenge = $this->statefulJson()->postJson('/api/v1/auth/two-factor/challenge', ['code' => $code]);

        $challenge->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_works_once_at_login(): void
    {
        $user = $this->createChamberUser();
        /** @var TwoFactorService $service */
        $service = app(TwoFactorService::class);
        $setup = $service->beginSetup($user);
        $confirmed = $service->confirmSetup($user, $this->google2fa->getCurrentOtp($setup['secret']));
        $recoveryCode = $confirmed['recovery_codes'][0];
        $user = $user->fresh();

        $this->statefulJson()->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ])->assertJsonPath('two_factor_required', true);

        $this->statefulJson()->postJson('/api/v1/auth/two-factor/challenge', [
            'recovery_code' => $recoveryCode,
        ])->assertOk();

        $this->assertAuthenticatedAs($user);

        $this->statefulJson()->postJson('/api/v1/auth/logout');

        $this->statefulJson()->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ]);

        $this->statefulJson()->postJson('/api/v1/auth/two-factor/challenge', [
            'recovery_code' => $recoveryCode,
        ])->assertStatus(422);
    }

    public function test_secrets_are_hidden_from_me_and_status_json(): void
    {
        $user = $this->enableTwoFactorForUser($this->createChamberUser());

        Sanctum::actingAs($user, ['*']);

        $me = $this->getJson('/api/v1/auth/me');
        $me->assertOk()
            ->assertJsonPath('user.two_factor_enabled', true);

        $encoded = json_encode($me->json());
        $this->assertStringNotContainsString($user->two_factor_secret, (string) $encoded);
        $this->assertStringNotContainsString($user->two_factor_recovery_codes, (string) $encoded);

        $status = $this->getJson('/api/v1/auth/two-factor/status');
        $status->assertOk()
            ->assertJsonMissing(['two_factor_secret', 'two_factor_recovery_codes']);
    }

    public function test_chamber_can_require_two_factor_without_blocking_login_without_enrollment(): void
    {
        $user = $this->createChamberUser();

        ChamberSetting::withoutGlobalScopes()->create([
            'chamber_id' => $user->current_chamber_id,
            'group' => 'security',
            'key' => 'require_two_factor',
            'value' => true,
        ]);

        $response = $this->statefulJson()->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password@123',
        ]);

        $response->assertOk()
            ->assertJsonPath('two_factor_enrollment_required', true);

        $this->assertAuthenticatedAs($user);
    }

    private function createChamberUser(): User
    {
        $chamber = Chamber::create([
            'name' => '2FA Chamber',
            'slug' => '2fa-chamber',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'twofa@advocatesuite.test',
            'password' => 'Password@123',
            'current_chamber_id' => $chamber->id,
        ]);
        $user->assignRole('advocate');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $user->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return $user;
    }

    private function enableTwoFactorForUser(User $user): User
    {
        /** @var TwoFactorService $service */
        $service = app(TwoFactorService::class);
        $setup = $service->beginSetup($user);
        $service->confirmSetup($user, $this->google2fa->getCurrentOtp($setup['secret']));

        return $user->fresh();
    }

}