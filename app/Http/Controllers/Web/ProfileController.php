<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\EmployeeProfile;
use App\Services\Audit\AuditService;
use App\Services\Auth\TwoFactorService;
use App\Services\Identity\IdentityClaimService;
use App\Support\KenyanNationalId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditService          $audit,
        private readonly TwoFactorService      $tfa,
        private readonly IdentityClaimService  $claims,
    ) {}

    public function edit(Request $request)
    {
        $user = $request->user();
        $tfaInfo = $request->session()->pull('tfa.setup');

        $tfaQrSvg = null;
        if ($tfaInfo) {
            try {
                $tfaQrSvg = (new \PragmaRX\Google2FAQRCode\Google2FA())
                    ->getQRCodeInline(config('app.name', 'HR Assist'), $user->email, $tfaInfo['secret']);
            } catch (\Throwable $e) {
                $tfaQrSvg = null;
            }
        }

        return view('profile.edit', compact('user', 'tfaInfo', 'tfaQrSvg'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $user   = $request->user();
        $data   = $request->validated();
        $before = $user->only(['first_name','last_name','email','phone','national_id','timezone','locale']);

        // Safety net: never overwrite a verified NID.
        if ($user->isNidLocked() && isset($data['national_id'])
            && !KenyanNationalId::equals($user->national_id, $data['national_id'])) {
            unset($data['national_id']);
        }

        $user->fill($data)->save();

        $this->audit->record('profile.update', $user, $user, $before, $user->fresh()->toArray());
        return redirect()->route('profile.edit')->with('status', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        $this->audit->record('profile.password_change', $user, $user);
        return redirect()->route('profile.edit')->with('status', 'Password updated.');
    }

    /* ============================================ Identity (NID) claim */

    public function submitIdentity(Request $request)
    {
        $request->validate([
            'national_id' => ['required', 'string', new \App\Rules\KenyanNationalIdRule()],
            'photo'       => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'consent'     => ['accepted'],
        ], [
            'photo.required' => 'Please upload a clear photo of your National ID.',
            'photo.max'      => 'The photo must be under 6 MB.',
            'consent.accepted' => 'You must consent to identity verification.',
        ]);

        try {
            $this->claims->submit(
                $request->user(),
                $request->string('national_id'),
                $request->file('photo'),
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['national_id' => $e->getMessage()]);
        }

        return redirect()->route('profile.edit')
            ->with('status', 'ID submitted for verification. Most reviews complete within 1–2 business days.');
    }

    /* ============================================ 2FA */

    public function enable2fa(Request $request)
    {
        $info = $this->tfa->generate($request->user());
        $request->session()->flash('tfa.setup', $info);
        return redirect()->route('profile.edit');
    }

    public function confirm2fa(Request $request)
    {
        $request->validate(['code' => ['required','string','size:6']]);

        if (!$this->tfa->confirm($request->user(), $request->string('code'))) {
            return redirect()->route('profile.edit')
                ->withErrors(['code' => 'The 6-digit code is invalid. Codes refresh every 30 seconds — try the latest one.']);
        }

        $this->audit->record('profile.2fa_enable', $request->user(), $request->user());
        return redirect()->route('profile.edit')->with('status', 'Two-factor authentication enabled.');
    }

    public function disable2fa(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string', function ($a, $v, $fail) use ($request) {
                if (!Hash::check($v, $request->user()->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
        ]);

        $this->tfa->disable($request->user());
        $this->audit->record('profile.2fa_disable', $request->user(), $request->user());
        return redirect()->route('profile.edit')->with('status', 'Two-factor authentication disabled.');
    }

    /* ============================================ Account deletion */

    public function destroy(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string', function ($a, $v, $fail) use ($request) {
                if (!Hash::check($v, $request->user()->password)) {
                    $fail('Password does not match. Your account was not deleted.');
                }
            }],
            'confirm_phrase' => ['required', 'in:DELETE'],
        ], [
            'confirm_phrase.in' => 'Type DELETE in capital letters to confirm.',
        ]);

        $user = $request->user();

        // Detach the user → employee bridge. Canonical employees + work_experiences
        // are intentionally preserved (records are keyed by National ID).
        EmployeeProfile::where('user_id', $user->id)->delete();

        $this->audit->record('account.delete', $user, $user, null, $user->only(['email','national_id']));

        Auth::guard('web')->logout();
        $user->delete(); // soft delete
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome')->with('status',
            'Your account has been deleted. Records linked to your National ID remain in the system, as required for verification integrity.');
    }
}
