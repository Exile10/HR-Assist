<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(private readonly Google2FA $google2fa) {}

    /** Begin enrollment: returns plaintext secret + otpauth URL for QR. */
    public function generate(User $user, string $issuer = 'HR Assist'): array
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user->forceFill([
            'two_factor_secret'         => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($this->newRecoveryCodes())),
            'two_factor_confirmed_at'   => null,
        ])->save();

        return [
            'secret'      => $secret,
            'otpauth_url' => $this->google2fa->getQRCodeUrl($issuer, $user->email, $secret),
        ];
    }

    public function confirm(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) return false;

        $secret = Crypt::decryptString($user->two_factor_secret);
        if (!$this->google2fa->verifyKey($secret, $code, window: 1)) {
            return false;
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        return true;
    }

    public function verify(User $user, string $code): bool
    {
        if (!$user->hasTwoFactor()) return true;

        $secret = Crypt::decryptString($user->two_factor_secret);
        return $this->google2fa->verifyKey($secret, $code, window: 1);
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        if (!$user->two_factor_recovery_codes) return false;

        $codes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?: [];
        $idx = array_search(strtolower($code), array_map('strtolower', $codes), true);
        if ($idx === false) return false;

        unset($codes[$idx]);
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($codes))),
        ])->save();
        return true;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
        ])->save();
    }

    /** @return string[] */
    private function newRecoveryCodes(int $n = 8): array
    {
        return collect(range(1, $n))
            ->map(fn () => Str::lower(Str::random(5)) . '-' . Str::lower(Str::random(5)))
            ->all();
    }
}
