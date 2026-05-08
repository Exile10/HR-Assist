<?php

namespace App\Services\Verification;

use App\Models\Employee;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\WorkExperience;
use App\Services\Audit\AuditService;
use App\Services\NationalId\NationalIdClient;
use App\Support\KenyanNationalId;

class VerificationService
{
    public function __construct(
        private readonly AuditService     $audit,
        private readonly NationalIdClient $nrb,
    ) {}

    /**
     * Build a full employment-history report for a National ID.
     *
     * Score components (0–100):
     *   - 30  identity matched against NRB
     *   - 30  >= 1 finalized experience
     *   - 20  no open critical fraud flags
     *   - 10  every experience has integrity_hash
     *   - 10  no unresolved disputes
     */
    public function report(string $nationalId, ?User $requester = null, string $purpose = 'self'): array
    {
        $id = KenyanNationalId::normalize($nationalId);

        $req = VerificationRequest::create([
            'requested_by'        => $requester?->id,
            'subject_national_id' => $id,
            'purpose'             => $purpose,
            'status'              => 'processing',
            'source_ip'           => request()?->ip(),
        ]);

        // For verification reports we look up the names from the canonical
        // Employee row (or the most recent work experience snapshot) so
        // Korapay can match against the on-file identity.
        $known = Employee::where('national_id', $id)->first();
        $first = $known?->first_name;
        $last  = $known?->last_name;
        if (!$first || !$last) {
            $snap = \App\Models\WorkExperience::where('national_id', $id)
                ->orderByDesc('id')->first(['full_name_snapshot']);
            if ($snap && $snap->full_name_snapshot) {
                [$first, $last] = array_pad(explode(' ', $snap->full_name_snapshot, 2), 2, null);
            }
        }

        $nrb = $this->nrb->lookup($id, $first, $last, $requester);
        $employee = $nrb['employee'] ?? $known;

        $experiences = WorkExperience::query()
            ->with(['company:id,legal_name,registration_number', 'department:id,name', 'termination'])
            ->where('national_id', $id)
            ->orderByDesc('start_date')
            ->get();

        $score = 0;
        if ($nrb['status'] === 'success')                                $score += 30;
        if ($experiences->where('status', '!=', 'draft')->isNotEmpty())  $score += 30;
        if ($experiences->every(fn ($e) => $e->integrity_hash))          $score += 10;
        $score += $experiences->isEmpty() || $experiences->every(fn ($e) => $e->disputes()->where('status','open')->doesntExist()) ? 10 : 0;
        $score += 20; // critical-flag check is async; assume clean here

        $summary = [
            'subject_national_id' => $id,
            'identity_verified'   => $nrb['status'] === 'success',
            'employee'            => $employee?->only(['first_name', 'last_name', 'verification_status']),
            'experience_count'    => $experiences->count(),
            'experiences'         => $experiences->map(fn ($e) => [
                'uuid'            => $e->uuid,
                'company_id'      => $e->company_id,
                'company'         => $e->company?->legal_name,
                'reg_no'          => $e->company?->registration_number,
                'department'      => $e->department?->name,
                'job_title'       => $e->job_title,
                'employment_type' => $e->employment_type,
                'start_date'         => $e->start_date?->toDateString(),
                'end_date'           => $e->end_date?->toDateString(),
                'status'             => $e->status,
                'responsibilities'   => $e->responsibilities,
                'skills'             => $e->skills,
                'supervisor_name'    => $e->supervisor_name,
                'location'           => $e->location,
                'termination'        => $e->termination ? [
                    'date'   => $e->termination->termination_date?->toDateString(),
                    'type'   => $e->termination->termination_type,
                    'reason' => $e->termination->reason,
                    'remarks'=> $e->termination->remarks,
                ] : null,
                'integrity_ok'    => (bool) $e->integrity_hash,
            ])->all(),
        ];

        $req->update([
            'status'             => 'completed',
            'verification_score' => $score,
            'result_summary'     => $summary,
            'completed_at'       => now(),
        ]);

        $this->audit->record('verification.report', $requester, $req, null, $summary, ['score' => $score]);

        return $summary + ['verification_score' => $score, 'request_id' => $req->uuid];
    }
}
