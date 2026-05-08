<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\Company\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $svc) {}

    public function index(Request $request)
    {
        $q = Company::query()
            ->when($request->filled('search'), fn ($qq) => $qq->where(function ($w) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $w->where('legal_name', 'like', $term)
                  ->orWhere('registration_number', 'like', $term);
            }))
            ->when($request->filled('status'), fn ($qq) => $qq->where('status', $request->string('status')))
            ->orderByDesc('created_at');

        return CompanyResource::collection($q->paginate($request->integer('per_page', 25)));
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = $this->svc->create($request->validated(), $request->user());
        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    public function show(Company $company): CompanyResource
    {
        return new CompanyResource($company);
    }

    public function update(UpdateCompanyRequest $request, Company $company): CompanyResource
    {
        return new CompanyResource($this->svc->update($company, $request->validated(), $request->user()));
    }

    public function suspend(Request $request, Company $company): CompanyResource
    {
        abort_unless($request->user()->hasPermission('companies.suspend'), 403);
        return new CompanyResource($this->svc->suspend($company, $request->user(),
            $request->string('reason')->toString()));
    }

    public function activate(Request $request, Company $company): CompanyResource
    {
        abort_unless($request->user()->hasPermission('companies.activate'), 403);
        return new CompanyResource($this->svc->activate($company, $request->user()));
    }
}
