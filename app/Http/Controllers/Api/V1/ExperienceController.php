<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Experience\StoreExperienceRequest;
use App\Http\Requests\Experience\TerminateExperienceRequest;
use App\Http\Resources\WorkExperienceResource;
use App\Models\Company;
use App\Models\HrProfile;
use App\Models\HeadHrProfile;
use App\Models\WorkExperience;
use App\Services\Experience\ExperienceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExperienceController extends Controller
{
    public function __construct(private readonly ExperienceService $svc) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $q = WorkExperience::query()
            ->with(['company:id,uuid,legal_name', 'department:id,name', 'termination'])
            ->when($request->filled('national_id'),
                fn ($qq) => $qq->where('national_id',
                    \App\Support\KenyanNationalId::normalize($request->string('national_id'))))
            ->when($request->filled('company_id'),
                fn ($qq) => $qq->whereHas('company', fn ($c) => $c->where('uuid', $request->string('company_id'))))
            ->when(!$user->isSystemAdmin(), function ($qq) use ($user) {
                $companyIds = $user->roles()
                    ->wherePivotNotNull('company_id')
                    ->pluck('role_user.company_id')
                    ->unique();
                $qq->whereIn('company_id', $companyIds);
            })
            ->orderByDesc('start_date');

        return WorkExperienceResource::collection($q->paginate($request->integer('per_page', 25)));
    }

    public function store(StoreExperienceRequest $request, Company $company): JsonResponse
    {
        $this->ensureCompanyAffiliation($request->user(), $company);

        $exp = $this->svc->create($company, $request->user(), $request->validated());
        return (new WorkExperienceResource($exp->load(['company', 'department'])))
            ->response()->setStatusCode(201);
    }

    public function show(WorkExperience $experience): WorkExperienceResource
    {
        return new WorkExperienceResource($experience->load(['company', 'department', 'termination']));
    }

    public function terminate(TerminateExperienceRequest $request, WorkExperience $experience): JsonResponse
    {
        $this->ensureCompanyAffiliation($request->user(), $experience->company);
        $this->svc->terminate($experience, $request->user(), $request->validated());
        return response()->json([
            'data' => new WorkExperienceResource($experience->fresh()->load(['company', 'department', 'termination'])),
        ]);
    }

    private function ensureCompanyAffiliation($user, Company $company): void
    {
        if ($user->isSystemAdmin()) return;

        $isHr = HrProfile::where('user_id', $user->id)
            ->where('company_id', $company->id)
            ->where('status', 'active')->exists();

        $isHead = HeadHrProfile::where('user_id', $user->id)
            ->where('company_id', $company->id)
            ->where('status', 'active')->exists();

        if (!$isHr && !$isHead) {
            throw new BusinessRuleException('You are not an active HR member of this company.', 'not_company_hr', 403);
        }
    }
}
