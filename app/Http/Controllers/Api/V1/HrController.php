<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\AddHrRequest;
use App\Models\Company;
use App\Models\HrProfile;
use App\Models\HeadHrProfile;
use App\Models\User;
use App\Services\Hr\HrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrController extends Controller
{
    public function __construct(private readonly HrService $svc) {}

    public function index(Request $request, Company $company)
    {
        abort_unless($this->canManage($request->user(), $company), 403);

        return response()->json([
            'data' => $company->hrProfiles()->with('user:id,first_name,last_name,email')
                ->orderByDesc('created_at')->paginate(25),
        ]);
    }

    public function store(AddHrRequest $request, Company $company): JsonResponse
    {
        abort_unless($this->canManage($request->user(), $company), 403);
        $profile = $this->svc->addHr($company, $request->validated(), $request->user(),
            $request->integer('department_id') ?: null);
        return response()->json(['data' => $profile->load('user')], 201);
    }

    public function suspend(Request $request, Company $company, HrProfile $hrProfile): JsonResponse
    {
        abort_unless($this->canManage($request->user(), $company), 403);
        return response()->json(['data' => $this->svc->suspend(
            $hrProfile, $request->user(), $request->string('reason')->toString()
        )]);
    }

    public function reinstate(Request $request, Company $company, HrProfile $hrProfile): JsonResponse
    {
        abort_unless($this->canManage($request->user(), $company), 403);
        return response()->json(['data' => $this->svc->reinstate($hrProfile, $request->user())]);
    }

    public function promote(Request $request, Company $company, HrProfile $hrProfile): JsonResponse
    {
        abort_unless($this->canManage($request->user(), $company), 403);
        return response()->json(['data' => $this->svc->promote($hrProfile, $request->user())]);
    }

    public function appointHead(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->hasPermission('head_hr.appoint'), 403);
        $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $user = User::findOrFail($request->integer('user_id'));
        return response()->json(['data' => $this->svc->appointHeadHr($company, $user, $request->user())], 201);
    }

    public function revokeHead(Request $request, Company $company, HeadHrProfile $headHrProfile): JsonResponse
    {
        abort_unless($request->user()->hasPermission('head_hr.revoke'), 403);
        return response()->json(['data' => $this->svc->revokeHeadHr($headHrProfile, $request->user())]);
    }

    private function canManage(User $user, Company $company): bool
    {
        return $user->isSystemAdmin() || $user->hasPermission('hr.manage', $company->id);
    }
}
