<?php

namespace App\Services\Experience;

use App\Events\ExperienceCreated;
use App\Events\ExperienceTerminated;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmploymentTermination;
use App\Models\ExperienceStatus;
use App\Models\User;
use App\Models\WorkExperience;
use App\Services\Audit\AuditService;
use App\Services\Fraud\FraudEngine;
use App\Services\NationalId\NationalIdClient;
use App\Support\KenyanNationalId;
use Illuminate\Support\Facades\DB;

class ExperienceService
{
    public function __construct(
        private readonly AuditService      $audit,
        private readonly NationalIdClient  $nrb,
        private readonly FraudEngine       $fraud,
    ) {}

    /**
     * Create + finalize a work experience.
     *
     * Enforces:
     *   - HR cannot record their own experience (national_id match)
     *   - Company is auto-assigned from the actor's HR membership
     *   - National ID is resolved against NRB (best-effort)
     *   - Record is immediately set to `finalized` and integrity-hashed
     */
    public function create(Company $company, User $actor, array $data): WorkExperience
    {
        $nationalId = KenyanNationalId::normalize($data['national_id']);

        // R1 — HR cannot record their own experience
        if ($actor->national_id && KenyanNationalId::equals($actor->national_id, $nationalId)) {
            $this->audit->record('experience.create.blocked_self', $actor, null, null, null, [
                'national_id' => $nationalId,
            ]);
            throw new BusinessRuleException(
                'You cannot record an experience against your own National ID.',
                'self_experience_forbidden'
            );
        }

        // R2 — Anti-collusion: only Head HR (or system admin) may record an
        // experience whose subject is themselves an active Standard HR at the
        // same company. Without this, two Standard HRs could record sham
        // employment for each other.
        $targetIsStandardHrHere = \App\Models\HrProfile::query()
            ->whereHas('user', fn ($q) => $q->where('national_id', $nationalId))
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->exists();

        if ($targetIsStandardHrHere
            && !$actor->isSystemAdmin()
            && !$actor->hasRole(\App\Enums\RoleSlug::HeadHr, $company->id)) {
            $this->audit->record('experience.create.blocked_collusion', $actor, null, null, null, [
                'national_id' => $nationalId, 'company_id' => $company->id,
            ]);
            throw new BusinessRuleException(
                'Only the Head HR (or a system administrator) can record work experiences for HR staff at this company.',
                'standard_hr_collusion_forbidden',
                403
            );
        }

        // R2 — best-effort NRB lookup; non-blocking on error
        $nrb = $this->nrb->lookup($nationalId, $data['first_name'] ?? null, $data['last_name'] ?? null, $actor);
        $employee = $nrb['employee'] ?? Employee::firstOrCreate(
            ['national_id' => $nationalId],
            [
                'first_name'          => $data['first_name'],
                'last_name'           => $data['last_name'],
                'verification_status' => 'unverified',
            ]
        );

        return DB::transaction(function () use ($company, $actor, $employee, $nationalId, $data, $nrb) {
            $experience = WorkExperience::create([
                'employee_id'        => $employee->id,
                'national_id'        => $nationalId,
                'full_name_snapshot' => trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')),
                'company_id'         => $company->id,
                'department_id'      => $data['department_id'] ?? null,
                'job_title'          => $data['job_title'],
                'employment_type'    => $data['employment_type'],
                'start_date'         => $data['start_date'],
                'end_date'           => $data['end_date']           ?? null,
                'responsibilities'   => $data['responsibilities']   ?? null,
                'skills'             => $data['skills']             ?? null,
                'employment_status'  => $data['employment_status']  ?? 'active',
                'supervisor_name'    => $data['supervisor_name']    ?? null,
                'supervisor_contact' => $data['supervisor_contact'] ?? null,
                'location'           => $data['location']           ?? null,
                'salary_currency'    => $data['salary_currency']    ?? null,
                'salary_min'         => $data['salary_min']         ?? null,
                'salary_max'         => $data['salary_max']         ?? null,
                'performance_notes'  => $data['performance_notes']  ?? null,
                'status'             => 'finalized',
                'finalized_at'       => now(),
                'finalized_by'       => $actor->id,
                'created_by'         => $actor->id,
            ]);

            $experience->integrity_hash = $this->integrityHash($experience);
            $experience->save();

            ExperienceStatus::create([
                'work_experience_id' => $experience->id,
                'status'             => 'finalized',
                'changed_by'         => $actor->id,
                'reason'             => 'initial finalization',
                'ip_address'         => request()?->ip(),
                'occurred_at'        => now(),
            ]);

            $this->audit->record('experience.create', $actor, $experience, null, $experience->fresh()->toArray(), [
                'nrb_status' => $nrb['status'] ?? null,
            ]);

            // Fraud signals (duplicate-job, excessive creation, etc.)
            $this->fraud->scanExperience($experience, $actor);

            $fresh = $experience->fresh();
            ExperienceCreated::dispatch($fresh);
            return $fresh;
        });
    }

    /**
     * Append termination data to a finalized experience. The experience row
     * itself is not edited beyond setting status=terminated.
     */
    public function terminate(WorkExperience $experience, User $actor, array $data): EmploymentTermination
    {
        if ($experience->status === 'terminated') {
            throw new BusinessRuleException('Experience is already terminated.', 'already_terminated');
        }
        if (!$experience->isFinalized()) {
            throw new BusinessRuleException('Only finalized experiences can be terminated.', 'not_finalized');
        }

        // Anti-collusion: a Standard HR can't terminate the experience of
        // another active HR member at the same company.
        if (KenyanNationalId::equals($experience->national_id, $actor->national_id ?? '')) {
            throw new BusinessRuleException(
                'You cannot terminate your own employment record.',
                'self_terminate_forbidden'
            );
        }
        $targetIsHrHere = \App\Models\HrProfile::query()
            ->whereHas('user', fn ($q) => $q->where('national_id', $experience->national_id))
            ->where('company_id', $experience->company_id)
            ->where('status', 'active')
            ->exists();
        if ($targetIsHrHere
            && !$actor->isSystemAdmin()
            && !$actor->hasRole(\App\Enums\RoleSlug::HeadHr, $experience->company_id)) {
            throw new BusinessRuleException(
                'Only the Head HR (or a system administrator) can record terminations for HR staff at this company.',
                'standard_hr_collusion_forbidden',
                403
            );
        }

        return DB::transaction(function () use ($experience, $actor, $data) {
            $termination = EmploymentTermination::create([
                'work_experience_id'  => $experience->id,
                'termination_date'    => $data['termination_date'],
                'termination_type'    => $data['termination_type'],
                'reason'              => $data['reason'],
                'remarks'             => $data['remarks'] ?? null,
                'eligible_for_rehire' => $data['eligible_for_rehire'] ?? null,
                'recorded_by'         => $actor->id,
                'recorded_at'         => now(),
            ]);
            $termination->integrity_hash = hash('sha256',
                json_encode($termination->only([
                    'work_experience_id', 'termination_date', 'termination_type',
                    'reason', 'remarks', 'eligible_for_rehire', 'recorded_by',
                ])) . config('hr_assist.audit.hash_secret')
            );
            $termination->save();

            $before = $experience->toArray();
            $experience->update([
                'status'            => 'terminated',
                'employment_status' => 'ended',
                'end_date'          => $data['termination_date'],
            ]);

            ExperienceStatus::create([
                'work_experience_id' => $experience->id,
                'status'             => 'terminated',
                'changed_by'         => $actor->id,
                'reason'             => $data['termination_type'],
                'ip_address'         => request()?->ip(),
                'occurred_at'        => now(),
            ]);

            $this->audit->record('experience.terminate', $actor, $experience, $before, $experience->fresh()->toArray());

            ExperienceTerminated::dispatch($experience->fresh());
            return $termination;
        });
    }

    /**
     * Create a system-owned, draft work-experience for a newly-appointed
     * Head HR. Bypasses the self-block (the *system* is creating the row, not
     * the appointee). The new Head HR may later finalize it themselves via
     * `finalizeHeadHrDraft()`. Until finalized, the row is `status=draft` and
     * does not appear in verification reports.
     */
    public function createHeadHrDraft(Company $company, User $newHeadHr, User $actor): ?WorkExperience
    {
        // Need an NID to anchor the record
        if (!$newHeadHr->national_id) return null;

        $nid = KenyanNationalId::normalize($newHeadHr->national_id);

        // If they already have an open record at this company, don't duplicate
        $existing = WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $nid)
            ->whereIn('status', ['draft', 'finalized'])
            ->whereNull('end_date')
            ->first();
        if ($existing) return $existing;

        return DB::transaction(function () use ($company, $newHeadHr, $actor, $nid) {
            $employee = Employee::firstOrCreate(
                ['national_id' => $nid],
                [
                    'first_name'          => $newHeadHr->first_name,
                    'last_name'           => $newHeadHr->last_name,
                    'verification_status' => $newHeadHr->isNidLocked() ? 'verified' : 'unverified',
                ]
            );

            $exp = WorkExperience::create([
                'employee_id'        => $employee->id,
                'national_id'        => $nid,
                'full_name_snapshot' => trim("{$newHeadHr->first_name} {$newHeadHr->last_name}"),
                'company_id'         => $company->id,
                'job_title'          => 'Head HR',
                'employment_type'    => 'full_time',
                'start_date'         => now()->toDateString(),
                'employment_status'  => 'active',
                'status'             => 'draft',
                'system_created'     => true,
                'created_by'         => $actor->id,
            ]);

            \App\Models\ExperienceStatus::create([
                'work_experience_id' => $exp->id,
                'status'             => 'draft',
                'changed_by'         => $actor->id,
                'reason'             => 'Auto-created by Head HR appointment',
                'occurred_at'        => now(),
            ]);

            $this->audit->record('experience.head_hr.draft_created', $actor, $exp, null, $exp->fresh()->toArray());

            return $exp;
        });
    }

    /**
     * Allow a Head HR to fill in their own auto-created draft (responsibilities,
     * supervisor, location, skills, salary range). Once finalized, it becomes
     * immutable like any other experience.
     */
    public function finalizeHeadHrDraft(WorkExperience $draft, User $actor, array $data): WorkExperience
    {
        if (!$draft->system_created || $draft->status !== 'draft') {
            throw new BusinessRuleException('This record is not a finalize-able draft.', 'not_a_draft');
        }
        if (!KenyanNationalId::equals($actor->national_id ?? '', $draft->national_id)) {
            throw new BusinessRuleException(
                'You can only finalize your own auto-generated Head HR record.',
                'not_your_draft', 403
            );
        }

        return DB::transaction(function () use ($draft, $actor, $data) {
            $before = $draft->toArray();
            $draft->fill([
                'responsibilities'   => $data['responsibilities']   ?? null,
                'skills'             => $data['skills']             ?? null,
                'supervisor_name'    => $data['supervisor_name']    ?? null,
                'supervisor_contact' => $data['supervisor_contact'] ?? null,
                'location'           => $data['location']           ?? null,
                'salary_currency'    => $data['salary_currency']    ?? null,
                'salary_min'         => $data['salary_min']         ?? null,
                'salary_max'         => $data['salary_max']         ?? null,
                'status'             => 'finalized',
                'finalized_at'       => now(),
                'finalized_by'       => $actor->id,
            ])->save();
            $draft->integrity_hash = $this->integrityHash($draft);
            $draft->save();

            \App\Models\ExperienceStatus::create([
                'work_experience_id' => $draft->id,
                'status'             => 'finalized',
                'changed_by'         => $actor->id,
                'reason'             => 'Head HR self-finalized draft',
                'occurred_at'        => now(),
            ]);

            $this->audit->record('experience.head_hr.draft_finalized', $actor, $draft, $before, $draft->fresh()->toArray());

            ExperienceCreated::dispatch($draft->fresh());
            return $draft->fresh();
        });
    }

    /** Auto-terminate the previous Head HR's open record when a successor takes over. */
    public function autoTerminatePreviousHeadHr(Company $company, User $previousHeadHr, User $newHeadHr): ?EmploymentTermination
    {
        if (!$previousHeadHr->national_id) return null;
        $nid = KenyanNationalId::normalize($previousHeadHr->national_id);

        $open = WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $nid)
            ->whereIn('status', ['finalized', 'draft'])
            ->whereNull('end_date')
            ->latest('start_date')
            ->first();

        if (!$open || $open->status !== 'finalized') return null;

        return DB::transaction(function () use ($open, $newHeadHr) {
            $termination = EmploymentTermination::create([
                'work_experience_id'  => $open->id,
                'termination_date'    => now()->toDateString(),
                'termination_type'    => 'end_of_contract',
                'reason'              => 'Succeeded by ' . trim("{$newHeadHr->first_name} {$newHeadHr->last_name}") . '. Tenure ended automatically on appointment of successor.',
                'remarks'             => 'Auto-recorded; the new Head HR may amend the reason from the disputes flow if details differ.',
                'recorded_by'         => $newHeadHr->id,
                'recorded_at'         => now(),
            ]);
            $open->update([
                'status'            => 'terminated',
                'employment_status' => 'ended',
                'end_date'          => $termination->termination_date,
            ]);
            \App\Models\ExperienceStatus::create([
                'work_experience_id' => $open->id,
                'status'             => 'terminated',
                'changed_by'         => $newHeadHr->id,
                'reason'             => 'Successor appointed',
                'occurred_at'        => now(),
            ]);
            $this->audit->record('experience.head_hr.auto_terminated', $newHeadHr, $open, null, $open->fresh()->toArray());
            ExperienceTerminated::dispatch($open->fresh());
            return $termination;
        });
    }

    private function integrityHash(WorkExperience $w): string
    {
        $payload = $w->only([
            'employee_id', 'national_id', 'full_name_snapshot', 'company_id',
            'department_id', 'job_title', 'employment_type', 'start_date', 'end_date',
            'responsibilities', 'skills', 'employment_status', 'supervisor_name',
            'location', 'salary_currency', 'salary_min', 'salary_max',
            'finalized_at', 'finalized_by', 'created_by',
        ]);
        return hash('sha256', json_encode($payload) . config('hr_assist.audit.hash_secret'));
    }
}
