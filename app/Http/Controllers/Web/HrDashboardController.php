<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Experience\StoreExperienceRequest;
use App\Models\Company;
use App\Models\HrProfile;
use App\Models\HeadHrProfile;
use App\Models\WorkExperience;
use App\Services\Experience\ExperienceService;
use App\Services\Verification\VerificationService;
use Illuminate\Http\Request;

class HrDashboardController extends Controller
{
    public function __construct(
        private readonly ExperienceService $exp,
        private readonly VerificationService $verifySvc,
    ) {}

    public function dashboard(Request $request)
    {
        $company = $this->resolveCompany($request);
        $stats = [
            'experiences'           => WorkExperience::where('company_id', $company->id)->count(),
            'active_staff'          => WorkExperience::where('company_id', $company->id)->where('employment_status', 'active')->distinct('national_id')->count('national_id'),
            'pending_verifications' => 0,
        ];
        $recentExperiences = WorkExperience::where('created_by', $request->user()->id)
            ->orderByDesc('created_at')->limit(8)->get();

        return view('hr.dashboard', compact('company', 'stats', 'recentExperiences'));
    }

    public function createExperience(Request $request)
    {
        $company = $this->resolveCompany($request);
        return view('hr.experiences.create', compact('company'));
    }

    public function storeExperience(StoreExperienceRequest $request)
    {
        $company = $this->resolveCompany($request);
        $this->exp->create($company, $request->user(), $request->validated());
        return redirect()->route('hr.dashboard')->with('status', 'Experience finalized.');
    }

    public function search(Request $request)
    {
        $request->validate(['national_id' => ['required', 'string', new \App\Rules\KenyanNationalIdRule()]]);
        $company = $this->resolveCompany($request);
        $report  = $this->verifySvc->report($request->string('national_id'), $request->user(), 'hiring');
        return view('hr.search-result', ['report' => $report, 'company' => $company]);
    }

    /** Active employees the HR can manage (terminate, etc.) at their company. */
    public function activeEmployees(Request $request)
    {
        $company = $this->resolveCompany($request);
        $rows = WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('status', 'finalized')
            ->whereNull('end_date')
            ->orderByDesc('start_date')
            ->paginate(40);

        return view('hr.experiences.active', compact('company', 'rows'));
    }

    public function terminateForm(Request $request, WorkExperience $experience)
    {
        $this->ensureSameCompany($request, $experience);
        $experience->load('company');
        return view('hr.experiences.terminate', compact('experience'));
    }

    public function terminate(\App\Http\Requests\Experience\TerminateExperienceRequest $request, WorkExperience $experience)
    {
        $this->ensureSameCompany($request, $experience);

        try {
            $this->exp->terminate($experience, $request->user(), $request->validated());
        } catch (\App\Exceptions\BusinessRuleException $e) {
            return back()->withErrors(['termination' => $e->getMessage()]);
        }

        return redirect()->route('hr.dashboard')
            ->with('status', "Termination recorded for {$experience->full_name_snapshot}.");
    }

    private function ensureSameCompany(Request $request, WorkExperience $experience): void
    {
        if ($request->user()->isSystemAdmin()) return;
        $company = $this->resolveCompany($request);
        abort_unless($experience->company_id === $company->id, 403,
            "You can only terminate experiences at the company you're currently signed in for.");
    }

    /**
     * Show the "fill in my own Head HR record" form. Only available when the
     * signed-in Head HR has an auto-created draft at the active company.
     */
    public function headHrDraftForm(Request $request)
    {
        $company = $this->resolveCompany($request);
        $user    = $request->user();

        $draft = WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $user->national_id)
            ->where('system_created', true)
            ->where('status', 'draft')
            ->first();

        return view('hr.experiences.head-hr-draft', compact('company', 'draft'));
    }

    public function headHrDraftFinalize(Request $request)
    {
        $company = $this->resolveCompany($request);
        $user    = $request->user();

        $draft = WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $user->national_id)
            ->where('system_created', true)
            ->where('status', 'draft')
            ->firstOrFail();

        $data = $request->validate([
            'responsibilities'   => ['required', 'string', 'max:5000'],
            'skills'             => ['nullable', 'string', 'max:1000'],
            'supervisor_name'    => ['nullable', 'string', 'max:191'],
            'supervisor_contact' => ['nullable', 'string', 'max:191'],
            'location'           => ['nullable', 'string', 'max:191'],
            'salary_currency'    => ['nullable', 'string', 'size:3'],
            'salary_min'         => ['nullable', 'numeric', 'min:0'],
            'salary_max'         => ['nullable', 'numeric', 'gte:salary_min'],
        ]);
        if (isset($data['skills'])) {
            $data['skills'] = collect(explode(',', $data['skills']))->map('trim')->filter()->values()->all();
        }

        try {
            $this->exp->finalizeHeadHrDraft($draft, $user, $data);
        } catch (\App\Exceptions\BusinessRuleException $e) {
            return back()->withErrors(['draft' => $e->getMessage()]);
        }

        return redirect()->route('hr.dashboard')->with('status', 'Your Head HR record has been finalized.');
    }

    /** Allow the user to switch between companies they're HR at. */
    public function switchCompany(Request $request)
    {
        $request->validate(['company_id' => ['required', 'integer']]);
        $user = $request->user();
        $companyId = $request->integer('company_id');

        $allowed = $this->userCompanyIds($user)->contains($companyId);
        abort_unless($allowed, 403, "You're not an HR member of that company.");

        $request->session()->put('hr.active_company_id', $companyId);
        return back()->with('status', 'Company switched.');
    }

    /**
     * Resolve the active company for HR-scoped pages. Honours the
     * `hr.active_company_id` session value if the user still has access there;
     * otherwise picks the first active membership (Head HR > Standard HR).
     */
    private function resolveCompany(Request $request): Company
    {
        $user = $request->user();
        $allowed = $this->userCompanyIds($user);

        // No active HR membership? Redirect to /me with a friendly note
        // rather than 403'ing — they're still a person and may want to
        // see their own work history.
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

        // Default: prefer Head HR membership if any, else first Standard HR
        $head = HeadHrProfile::where('user_id', $user->id)->where('status', 'active')
            ->with('company')->first();
        if ($head) {
            $request->session()->put('hr.active_company_id', $head->company_id);
            return $head->company;
        }
        $hr = HrProfile::where('user_id', $user->id)->where('status', 'active')
            ->with('company')->firstOrFail();
        $request->session()->put('hr.active_company_id', $hr->company_id);
        return $hr->company;
    }

    private function userCompanyIds($user): \Illuminate\Support\Collection
    {
        return HeadHrProfile::where('user_id', $user->id)->where('status', 'active')->pluck('company_id')
            ->merge(HrProfile::where('user_id', $user->id)->where('status', 'active')->pluck('company_id'))
            ->unique()
            ->values();
    }
}
