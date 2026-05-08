<?php

namespace App\Services\Auth;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Support\KenyanNationalId;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const LOGIN_MAX_ATTEMPTS = 5;
    public const LOGIN_DECAY_SECS   = 60;
    public const LOCKOUT_AFTER      = 5;

    /**
     * Register a new self-service Employee user.
     *
     * @param array{first_name:string,last_name:string,email:string,phone?:string,national_id?:string,password:string} $data
     */
    public function registerEmployee(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'first_name'  => $data['first_name'],
                'last_name'   => $data['last_name'],
                'email'       => strtolower($data['email']),
                'phone'       => $data['phone']       ?? null,
                'national_id' => isset($data['national_id'])
                    ? KenyanNationalId::normalize($data['national_id'])
                    : null,
                'password'    => $data['password'],
                'status'      => UserStatus::Pending,
            ]);

            $employeeRole = Role::where('slug', RoleSlug::Employee->value)->firstOrFail();
            $user->roles()->attach($employeeRole->id, [
                'company_id'  => null,
                'assigned_at' => now(),
            ]);

            $user->sendEmailVerificationNotification();
            return $user;
        });
    }

    /**
     * Attempt password authentication. Returns the user on success; throws
     * ValidationException with a localizable error key on failure.
     */
    public function attempt(string $email, string $password, Request $request): User
    {
        $email = strtolower($email);
        $key   = 'login:' . sha1($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::LOGIN_MAX_ATTEMPTS)) {
            event(new Lockout($request));
            $this->recordHistory(null, $email, 'locked', $request);
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::LOGIN_DECAY_SECS);
            $this->onFailedAttempt($user, $email, $request);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->status === UserStatus::Suspended || $user->status === UserStatus::Locked) {
            $this->recordHistory($user, $email, 'locked', $request);
            throw ValidationException::withMessages(['email' => __('auth.suspended')]);
        }

        RateLimiter::clear($key);
        $user->forceFill([
            'failed_login_attempts' => 0,
            'last_login_at'         => now(),
            'last_login_ip'         => $request->ip(),
        ])->save();

        $this->recordHistory($user, $email, $user->hasTwoFactor() ? 'mfa_required' : 'success', $request);
        return $user;
    }

    public function logout(User $user): void
    {
        if ($token = $user->currentAccessToken()) {
            $token->delete();
        }
        Auth::guard('web')->logout();
    }

    /* ---------------------------------------------------------------- */

    private function onFailedAttempt(?User $user, string $email, Request $request): void
    {
        if ($user) {
            $user->increment('failed_login_attempts');
            if ($user->failed_login_attempts >= self::LOCKOUT_AFTER) {
                $user->forceFill([
                    'status'        => UserStatus::Locked,
                    'locked_until'  => now()->addMinutes(30),
                ])->save();
            }
        }
        $this->recordHistory($user, $email, 'failed', $request);
    }

    private function recordHistory(?User $user, string $email, string $outcome, Request $request): void
    {
        LoginHistory::create([
            'user_id'         => $user?->id,
            'email_attempted' => $email,
            'outcome'         => $outcome,
            'ip_address'      => $request->ip(),
            'user_agent'      => substr((string) $request->userAgent(), 0, 512),
            'occurred_at'     => now(),
        ]);
    }
}
