<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Audit\AuditService;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService  $svc,
        private readonly AuditService $audit,
    ) {}

    public function showLogin()    { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }

    public function register(RegisterRequest $request)
    {
        $user = $this->svc->registerEmployee($request->validated());
        $this->audit->record('account.register', $user, $user, null, $user->only(['email', 'national_id']));
        Auth::guard('web')->login($user);
        $this->audit->record('account.login', $user, $user, null, ['method' => 'after_register']);
        return redirect()->intended(route('me.dashboard'));
    }

    public function login(LoginRequest $request)
    {
        $user = $this->svc->attempt(
            $request->string('email'),
            $request->string('password'),
            $request,
        );

        if ($user->hasTwoFactor()) {
            session(['2fa.user_id' => $user->id]);
            $this->audit->record('account.login.2fa_required', $user, $user);
            return redirect()->route('login.2fa');
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->audit->record('account.login', $user, $user, null, ['method' => 'password']);
        return redirect()->intended($this->landing($user));
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->audit->record('account.logout', $user, $user);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function landing($user): string
    {
        if ($user->isSystemAdmin()) return route('admin.dashboard');

        // Only send to the HR dashboard if they actually have an active
        // HR profile somewhere. A revoked Head HR / Standard HR may still
        // hold the role pivot, but they have no company to operate on —
        // they should land on their personal /me dashboard instead.
        $hasActiveMembership = \App\Models\HeadHrProfile::where('user_id', $user->id)
                ->where('status', 'active')->exists()
            || \App\Models\HrProfile::where('user_id', $user->id)
                ->where('status', 'active')->exists();

        return $hasActiveMembership ? route('hr.dashboard') : route('me.dashboard');
    }
}
