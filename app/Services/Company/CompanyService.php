<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    public function __construct(private readonly AuditService $audit) {}

    public function create(array $data, User $actor): Company
    {
        return DB::transaction(function () use ($data, $actor) {
            $company = Company::create($data + ['status' => 'pending']);
            $this->audit->record('company.create', $actor, $company, before: null, after: $company->fresh()->toArray());
            return $company;
        });
    }

    public function update(Company $company, array $data, User $actor): Company
    {
        return DB::transaction(function () use ($company, $data, $actor) {
            $before = $company->toArray();
            $company->fill($data)->save();
            $this->audit->record('company.update', $actor, $company, $before, $company->fresh()->toArray());
            return $company->refresh();
        });
    }

    public function suspend(Company $company, User $actor, ?string $reason = null): Company
    {
        return $this->setStatus($company, 'suspended', $actor, 'company.suspend', $reason);
    }

    public function activate(Company $company, User $actor): Company
    {
        return $this->setStatus($company, 'active', $actor, 'company.activate');
    }

    public function deactivate(Company $company, User $actor, ?string $reason = null): Company
    {
        return $this->setStatus($company, 'deactivated', $actor, 'company.deactivate', $reason);
    }

    private function setStatus(Company $company, string $status, User $actor, string $action, ?string $reason = null): Company
    {
        return DB::transaction(function () use ($company, $status, $actor, $action, $reason) {
            $before = $company->toArray();
            $company->status = $status;
            if ($status === 'active' && !$company->verified_at) {
                $company->verified_at      = now()->toDateString();
                $company->verified_by_user_id = $actor->id;
            }
            $company->save();

            $this->audit->record($action, $actor, $company, $before, $company->fresh()->toArray(),
                properties: ['reason' => $reason]);

            return $company->refresh();
        });
    }
}
