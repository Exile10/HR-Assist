<?php

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;

beforeEach(fn () => seedRolesAndPermissions());

it('enables and confirms 2FA for a user', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $payload = $this->postJson('/api/v1/auth/2fa/enable')
        ->assertOk()
        ->assertJsonStructure(['secret', 'otpauth_url'])
        ->json();

    $code = (new Google2FA())->getCurrentOtp($payload['secret']);
    $this->postJson('/api/v1/auth/2fa/confirm', ['code' => $code])
        ->assertOk()
        ->assertJsonPath('message', __('auth.2fa_enabled'));

    expect($user->fresh()->hasTwoFactor())->toBeTrue();
});

it('verifies a valid TOTP via the service', function () {
    $user = User::factory()->create();
    /** @var TwoFactorService $svc */
    $svc = app(TwoFactorService::class);
    $info = $svc->generate($user);
    $svc->confirm($user, (new Google2FA())->getCurrentOtp($info['secret']));

    $user->refresh();
    $code = (new Google2FA())->getCurrentOtp(Crypt::decryptString($user->two_factor_secret));
    expect($svc->verify($user, $code))->toBeTrue()
        ->and($svc->verify($user, '000000'))->toBeFalse();
});
