<?php

namespace App\Services\Fraud;

use App\Models\FraudFlag;
use App\Models\User;
use App\Models\WorkExperience;
use Illuminate\Support\Facades\DB;

/**
 * Heuristic fraud detection. Each rule emits a FraudFlag with a stable
 * rule_code, severity, and JSON evidence so investigators can drill down.
 *
 * Rules implemented in this phase:
 *  - DUPLICATE_JOB    : same employee, same company, overlapping dates
 *  - SELF_KIN_CREATE  : creator's last_name matches employee's last_name
 *  - BURST_CREATE     : same HR creating >10 experiences in 24h for distinct IDs
 *  - DATE_IMPLAUSIBLE : end_date before start_date, future start_date, etc.
 */
class FraudEngine
{
    public function scanExperience(WorkExperience $exp, User $actor): array
    {
        $flags = [];

        if ($f = $this->ruleDuplicateJob($exp, $actor))    $flags[] = $f;
        if ($f = $this->ruleSelfKinCreate($exp, $actor))   $flags[] = $f;
        if ($f = $this->ruleBurstCreate($exp, $actor))     $flags[] = $f;
        if ($f = $this->ruleDateImplausible($exp, $actor)) $flags[] = $f;

        return $flags;
    }

    private function ruleDuplicateJob(WorkExperience $exp, User $actor): ?FraudFlag
    {
        $overlap = WorkExperience::query()
            ->where('id', '!=', $exp->id)
            ->where('employee_id', $exp->employee_id)
            ->where('company_id', $exp->company_id)
            ->where(function ($q) use ($exp) {
                $q->whereBetween('start_date', [$exp->start_date, $exp->end_date ?? now()])
                  ->orWhereBetween('end_date',   [$exp->start_date, $exp->end_date ?? now()]);
            })
            ->exists();

        return $overlap
            ? $this->raise($exp, $actor, 'DUPLICATE_JOB', 'high',
                'Overlapping employment recorded for the same employee at the same company.')
            : null;
    }

    private function ruleSelfKinCreate(WorkExperience $exp, User $actor): ?FraudFlag
    {
        $actorLast = strtolower((string) $actor->last_name);
        $employeeLast = strtolower((string) ($exp->employee?->last_name ?? ''));

        return ($actorLast && $actorLast === $employeeLast)
            ? $this->raise($exp, $actor, 'SELF_KIN_CREATE', 'medium',
                'HR shares a last name with the employee — possible kinship conflict of interest.',
                ['actor_last' => $actorLast, 'employee_last' => $employeeLast])
            : null;
    }

    private function ruleBurstCreate(WorkExperience $exp, User $actor): ?FraudFlag
    {
        $count = DB::table('work_experiences')
            ->where('created_by', $actor->id)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return $count > 10
            ? $this->raise($exp, $actor, 'BURST_CREATE', 'medium',
                "Actor created {$count} experiences in the last 24 hours.",
                ['window_hours' => 24, 'count' => $count])
            : null;
    }

    private function ruleDateImplausible(WorkExperience $exp, User $actor): ?FraudFlag
    {
        if ($exp->end_date && $exp->end_date->lt($exp->start_date)) {
            return $this->raise($exp, $actor, 'DATE_IMPLAUSIBLE', 'high',
                'End date precedes start date.');
        }
        if ($exp->start_date->gt(now()->addMonth())) {
            return $this->raise($exp, $actor, 'DATE_IMPLAUSIBLE', 'low',
                'Start date is more than a month in the future.');
        }
        return null;
    }

    private function raise(WorkExperience $exp, User $actor, string $code, string $severity, string $description, array $evidence = []): FraudFlag
    {
        return FraudFlag::create([
            'subject_type' => WorkExperience::class,
            'subject_id'   => $exp->id,
            'raised_by'    => null, // system
            'rule_code'    => $code,
            'severity'     => $severity,
            'status'       => 'open',
            'description'  => $description,
            'evidence'     => $evidence + ['actor_id' => $actor->id, 'experience_uuid' => $exp->uuid],
        ]);
    }
}
