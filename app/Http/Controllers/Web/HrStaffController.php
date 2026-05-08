<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\AddHrRequest;
use App\Models\Company;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Services\Hr\HrService;
use Illuminate\Http\Request;

class HrStaffController extends Controller
{
    public function __construct(private readonly HrService $svc) {}

    public function index(Request $request)
    {
        $company = $this->resolveCompany($request);
        $staff = HrProfile::where('company_id', $company->id)
            ->with(['user', 'department'])
            ->orderBy('status')
            ->orderByDesc('appointed_at')
            ->paginate(40)
            ->withQueryString();

        return view('hr.staff.index', compact('company', 'staff'));
    }

    public function create(Request $request)
    {
        $company = $this->resolveCompany($request);
        $departments = \App\Models\Department::where('company_id', $company->id)->orderBy('name')->get();
        return view('hr.staff.create', compact('company', 'departments'));
    }

    public function store(AddHrRequest $request)
    {
        $company = $this->resolveCompany($request);
        $this->svc->addHr($company, $request->validated(), $request->user(),
            $request->integer('department_id') ?: null);

        return redirect()->route('hr.staff.index')->with('status', 'HR staff added. They will receive a verification email to set their password.');
    }

    public function suspend(Request $request, HrProfile $profile)
    {
        $this->ensureSameCompany($request, $profile);
        $this->svc->suspend($profile, $request->user(), $request->string('reason')->toString());
        return back()->with('status', 'HR staff suspended.');
    }

    public function reinstate(Request $request, HrProfile $profile)
    {
        $this->ensureSameCompany($request, $profile);
        $this->svc->reinstate($profile, $request->user());
        return back()->with('status', 'HR staff reinstated.');
    }

    public function promote(Request $request, HrProfile $profile)
    {
        $this->ensureSameCompany($request, $profile);
        // Only Head HR (or admin) can promote
        abort_unless($request->user()->isSystemAdmin()
            || $request->user()->hasRole(\App\Enums\RoleSlug::HeadHr, $profile->company_id), 403);

        $this->svc->promote($profile, $request->user());
        return back()->with('status', 'HR staff promoted to Head HR.');
    }

    /** Revoke an HR's role at the current company (e.g. they left or moved). */
    public function revoke(Request $request, HrProfile $profile)
    {
        $this->ensureSameCompany($request, $profile);

        $before = $profile->toArray();
        $profile->update(['status' => 'revoked', 'revoked_at' => now()]);

        $profile->user->roles()
            ->wherePivot('company_id', $profile->company_id)
            ->detach(\App\Models\Role::where('slug', \App\Enums\RoleSlug::Hr->value)->value('id'));

        app(\App\Services\Audit\AuditService::class)
            ->record('hr.revoke', $request->user(), $profile, $before, $profile->fresh()->toArray());

        return back()->with('status', 'HR staff role revoked at this company.');
    }

    /* ------------------------------------------------------------------ */

    private function resolveCompany(Request $request): Company
    {
        $user = $request->user();
        if ($user->isSystemAdmin() && $request->filled('company_id')) {
            return Company::findOrFail($request->integer('company_id'));
        }

        $allowed = HeadHrProfile::where('user_id', $user->id)->where('status', 'active')->pluck('company_id')
            ->merge(HrProfile::where('user_id', $user->id)->where('status', 'active')->pluck('company_id'))
            ->unique();

        // No active HR membership? Redirect to /me with a friendly note —
        // the user is still a person and may want to see their own history.
        if ($allowed->isEmpty()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect()->route('me.dashboard')->with('status',
                    "You're not currently registered as HR at any company. Showing your personal work history instead.")
            );
        }

        $sessionId = $request->session()->get('hr.active_company_id');
        if ($sessionId && $allowed->contains($sessionId)) {
            return Company::findOrFail($sessionId);
        }

        $head = HeadHrProfile::where('user_id', $user->id)->where('status', 'active')->first();
        if ($head) return $head->company;

        $hr = HrProfile::where('user_id', $user->id)->where('status', 'active')->firstOrFail();
        return $hr->company;
    }

    private function ensureSameCompany(Request $request, HrProfile $profile): void
    {
        if ($request->user()->isSystemAdmin()) return;
        $resolved = $this->resolveCompany($request);
        abort_if($profile->company_id !== $resolved->id, 403, 'Cross-company action denied.');
    }
}
