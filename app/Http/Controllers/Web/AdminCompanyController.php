<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Models\User;
use App\Services\Company\CompanyService;
use App\Services\Hr\HrService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $svc,
        private readonly HrService $hrSvc,
    ) {}

    public function index(Request $request)
    {
        $companies = Company::query()
            ->when($request->filled('search'), fn ($q) => $q->where('legal_name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->withCount(['hrProfiles', 'headHrProfiles'])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.companies.index', compact('companies'));
    }

    public function create()
    {
        return view('admin.companies.create');
    }

    public function store(StoreCompanyRequest $request)
    {
        $company = $this->svc->create($request->validated(), $request->user());
        return redirect()->route('admin.companies.show', $company)->with('status', 'Company created.');
    }

    public function show(Company $company)
    {
        $company->load([
            'headHrProfiles' => fn ($q) => $q->where('status', 'active')->with('user'),
            'hrProfiles'     => fn ($q) => $q->with('user', 'department'),
        ]);
        $stats = [
            'experiences' => \App\Models\WorkExperience::where('company_id', $company->id)->count(),
            'fraud_open'  => \App\Models\FraudFlag::whereHasMorph('subject', \App\Models\WorkExperience::class,
                                fn ($q) => $q->where('company_id', $company->id))
                            ->where('status', 'open')->count(),
        ];
        return view('admin.companies.show', compact('company', 'stats'));
    }

    public function edit(Company $company)
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $this->svc->update($company, $request->validated(), $request->user());
        return redirect()->route('admin.companies.show', $company)->with('status', 'Company updated.');
    }

    public function suspend(Request $request, Company $company)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $this->svc->suspend($company, $request->user(), $request->string('reason')->toString());
        return back()->with('status', 'Company suspended.');
    }

    public function activate(Request $request, Company $company)
    {
        $this->svc->activate($company, $request->user());
        return back()->with('status', 'Company activated.');
    }

    /* ----------------------------- Head HR management ----------------------------- */

    public function appointHeadHr(Request $request, Company $company)
    {
        $request->validate([
            'mode'        => ['required', 'in:existing,new'],
            'user_id'     => ['required_if:mode,existing', 'integer', 'exists:users,id'],
            'first_name'  => ['required_if:mode,new', 'string', 'max:96'],
            'last_name'   => ['required_if:mode,new', 'string', 'max:96'],
            'email'       => ['required_if:mode,new', 'email', 'max:191'],
        ]);

        if ($request->string('mode') === 'existing') {
            $user = User::findOrFail($request->integer('user_id'));
        } else {
            $user = User::firstOrCreate(
                ['email' => strtolower($request->string('email'))],
                [
                    'first_name' => $request->string('first_name'),
                    'last_name'  => $request->string('last_name'),
                    'password'   => Str::random(40),
                    'status'     => UserStatus::Pending,
                ]
            );
        }

        $this->hrSvc->appointHeadHr($company, $user, $request->user());
        return back()->with('status', "Appointed {$user->name} as Head HR.");
    }

    public function revokeHeadHr(Request $request, Company $company, HeadHrProfile $profile)
    {
        abort_if($profile->company_id !== $company->id, 404);
        $this->hrSvc->revokeHeadHr($profile, $request->user());
        return back()->with('status', 'Head HR revoked.');
    }

    /* ----------------------------- Standard HR management ----------------------------- */

    public function suspendHr(Request $request, Company $company, HrProfile $profile)
    {
        abort_if($profile->company_id !== $company->id, 404);
        $this->hrSvc->suspend($profile, $request->user(), $request->string('reason')->toString());
        return back()->with('status', 'HR staff suspended.');
    }

    public function reinstateHr(Request $request, Company $company, HrProfile $profile)
    {
        abort_if($profile->company_id !== $company->id, 404);
        $this->hrSvc->reinstate($profile, $request->user());
        return back()->with('status', 'HR staff reinstated.');
    }

    public function promoteHr(Request $request, Company $company, HrProfile $profile)
    {
        abort_if($profile->company_id !== $company->id, 404);
        $this->hrSvc->promote($profile, $request->user());
        return back()->with('status', 'HR staff promoted to Head HR.');
    }
}
