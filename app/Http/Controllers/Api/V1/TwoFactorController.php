<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $tfa) {}

    public function enable(Request $request): JsonResponse
    {
        return response()->json($this->tfa->generate($request->user()));
    }

    public function confirm(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);

        if (!$this->tfa->confirm($request->user(), $request->string('code'))) {
            throw ValidationException::withMessages(['code' => __('auth.2fa_invalid')]);
        }
        return response()->json(['message' => __('auth.2fa_enabled')]);
    }

    public function disable(Request $request): JsonResponse
    {
        $this->tfa->disable($request->user());
        return response()->json(['message' => __('auth.2fa_disabled')]);
    }

    /** Consume a challenge token + code, return a full access token. */
    public function challenge(TwoFactorChallengeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user  = $request->user();
        $token = $request->user()->currentAccessToken();

        if (!$token || !$token->can('2fa-challenge')) {
            throw ValidationException::withMessages(['code' => __('auth.2fa_invalid')]);
        }

        $ok = $request->filled('recovery_code')
            ? $this->tfa->consumeRecoveryCode($user, $request->string('recovery_code'))
            : $this->tfa->verify($user, $request->string('code'));

        if (!$ok) {
            throw ValidationException::withMessages(['code' => __('auth.2fa_invalid')]);
        }

        $token->delete();

        $abilities = $user->roles->pluck('slug')->map(fn ($s) => "role:{$s}")->all() ?: ['role:guest'];
        $newToken  = $user->createToken('api', $abilities);

        return (new UserResource($user->load('roles')))
            ->additional([
                'access_token' => $newToken->plainTextToken,
                'token_type'   => 'Bearer',
            ])
            ->response();
    }
}
