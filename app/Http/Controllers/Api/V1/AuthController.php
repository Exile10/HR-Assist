<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->registerEmployee($request->validated());

        return (new UserResource($user->load('roles')))
            ->additional(['message' => __('auth.registered')])
            ->response()
            ->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->auth->attempt(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request,
        );

        if ($user->hasTwoFactor()) {
            // issue a short-lived challenge token (ability: 2fa-challenge only)
            $challenge = $user->createToken('2fa-challenge', ['2fa-challenge'],
                now()->addMinutes(5));
            return response()->json([
                'two_factor_required' => true,
                'challenge_token'     => $challenge->plainTextToken,
            ]);
        }

        $token = $user->createToken(
            $request->string('device_name')->toString() ?: 'api',
            $this->abilitiesFor($user),
        );

        return (new UserResource($user->load('roles')))
            ->additional([
                'access_token' => $token->plainTextToken,
                'token_type'   => 'Bearer',
            ])
            ->response();
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->auth->logout($user);
        return response()->json(['message' => __('auth.logged_out')]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roles'));
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 422);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'              => $password,
                    'failed_login_attempts' => 0,
                    'remember_token'        => \Illuminate\Support\Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => __($status)]);
    }

    /** Compute Sanctum abilities from a user's roles + permissions. */
    private function abilitiesFor(User $user): array
    {
        $roles = $user->roles()->with('permissions:id,slug')->get();

        $abilities = $roles->pluck('slug')
            ->map(fn ($s) => "role:{$s}")
            ->merge($roles->pluck('permissions')->flatten()->pluck('slug'))
            ->unique()
            ->values()
            ->all();

        return $abilities ?: ['role:guest'];
    }
}
