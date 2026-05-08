<?php

namespace App\Services\Hr;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Experience\ExperienceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HrService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly ExperienceService $experiences,
    ) {}

    /** Appoint Head HR for a company. Only one active Head HR per company. */
    public function appointHeadHr(Company $company, User $user, User $actor): HeadHrProfile
    {
        return DB::transaction(function () use ($company, $user, $actor) {
            // 1. Find the predecessor (if any) BEFORE we revoke them, so we
            //    can auto-terminate their open Head HR work-experience.
            $predecessor = HeadHrProfile::with('user')
                ->where('company_id', $company->id)
                ->where('user_id', '!=', $user->id)
                ->where('status', 'active')
                ->first();

            // 2. Revoke any other active head HR for this company. Detach the
            //    role pivot too so the predecessor doesn't keep the head_hr
            //    role-flag at this company while their profile is revoked
            //    — that mismatch was sending them to /hr instead of /me.
            $predecessorIds = HeadHrProfile::where('company_id', $company->id)
                ->where('user_id', '!=', $user->id)
                ->where('status', 'active')
                ->pluck('user_id');

            if ($predecessorIds->isNotEmpty()) {
                HeadHrProfile::where('company_id', $company->id)
                    ->whereIn('user_id', $predecessorIds)
                    ->update(['status' => 'revoked', 'revoked_at' => now()]);

                $headHrRoleId = Role::where('slug', RoleSlug::HeadHr->value)->value('id');
                if ($headHrRoleId) {
                    DB::table('role_user')
                        ->where('role_id', $headHrRoleId)
                        ->whereIn('user_id', $predecessorIds)
                        ->where('company_id', $company->id)
                        ->delete();
                }
            }

            // 3. Re-appointment: if this user previously held the role, reactivate
            $existing = HeadHrProfile::withTrashed()
                ->where('user_id', $user->id)
                ->where('company_id', $company->id)
                ->first();

            if ($existing) {
                if ($existing->trashed()) $existing->restore();
                $before = $existing->toArray();
                $existing->update([
                    'status'       => 'active',
                    'appointed_by' => $actor->id,
                    'appointed_at' => now(),
                    'revoked_at'   => null,
                ]);
                $this->assignCompanyRole($user, RoleSlug::HeadHr, $company, $actor);
                $this->audit->record('head_hr.reappoint', $actor, $existing, $before, $existing->fresh()->toArray());
                $profile = $existing->refresh();
            } else {
                $profile = HeadHrProfile::create([
                    'user_id'      => $user->id,
                    'company_id'   => $company->id,
                    'appointed_by' => $actor->id,
                    'appointed_at' => now(),
                    'status'       => 'active',
                ]);
                $this->assignCompanyRole($user, RoleSlug::HeadHr, $company, $actor);
                $this->audit->record('head_hr.appoint', $actor, $profile, null, $profile->toArray());
            }

            // 4. Auto-terminate the predecessor's open Head HR work-experience
            //    (filed under the new Head HR as the recorder).
            if ($predecessor && $predecessor->user) {
                $this->experiences->autoTerminatePreviousHeadHr($company, $predecessor->user, $user);
            }

            // 5. Open a draft Head HR work-experience for the appointee.
            //    They'll later finalize it with their own responsibilities.
            $this->experiences->createHeadHrDraft($company, $user, $actor);

            return $profile;
        });
    }

    public function revokeHeadHr(HeadHrProfile $profile, User $actor): HeadHrProfile
    {
        return DB::transaction(function () use ($profile, $actor) {
            $before = $profile->toArray();
            $profile->update(['status' => 'revoked', 'revoked_at' => now()]);

            // detach role
            $profile->user->roles()
                ->wherePivot('company_id', $profile->company_id)
                ->detach(Role::where('slug', RoleSlug::HeadHr->value)->value('id'));

            $this->audit->record('head_hr.revoke', $actor, $profile, $before, $profile->fresh()->toArray());
            return $profile->refresh();
        });
    }

    /** Create or attach a Standard HR for the actor's company. */
    public function addHr(Company $company, array $userData, User $actor, ?int $departmentId = null): HrProfile
    {
        return DB::transaction(function () use ($company, $userData, $actor, $departmentId) {
            $user = User::firstOrCreate(
                ['email' => strtolower($userData['email'])],
                [
                    'first_name' => $userData['first_name'],
                    'last_name'  => $userData['last_name'],
                    'phone'      => $userData['phone']       ?? null,
                    'national_id'=> $userData['national_id'] ?? null,
                    'password'   => Str::random(32), // temp; reset flow required
                    'status'     => UserStatus::Pending,
                ]
            );

            // Re-employment support: if a previous profile exists, reactivate it
            // rather than blocking. Active duplicates are still rejected.
            $existing = HrProfile::withTrashed()
                ->where('user_id', $user->id)->where('company_id', $company->id)->first();

            if ($existing) {
                if ($existing->status === 'active' && !$existing->trashed()) {
                    throw new RuntimeException('User is already an active HR at this company.');
                }
                $before = $existing->toArray();
                if ($existing->trashed()) $existing->restore();
                $existing->update([
                    'status'        => 'active',
                    'department_id' => $departmentId ?? $existing->department_id,
                    'staff_number'  => $userData['staff_number'] ?? $existing->staff_number,
                    'job_title'     => $userData['job_title']    ?? $existing->job_title ?? 'HR Officer',
                    'appointed_by'  => $actor->id,
                    'appointed_at'  => now(),
                    'revoked_at'    => null,
                ]);
                $this->assignCompanyRole($user, RoleSlug::Hr, $company, $actor);
                $this->audit->record('hr.rehire', $actor, $existing, $before, $existing->fresh()->toArray());
                return $existing->refresh();
            }

            $profile = HrProfile::create([
                'user_id'       => $user->id,
                'company_id'    => $company->id,
                'department_id' => $departmentId,
                'staff_number'  => $userData['staff_number'] ?? null,
                'job_title'     => $userData['job_title']    ?? 'HR Officer',
                'status'        => 'active',
                'appointed_by'  => $actor->id,
                'appointed_at'  => now(),
            ]);

            $this->assignCompanyRole($user, RoleSlug::Hr, $company, $actor);

            // password-reset notification kicks in via the package's flow
            $user->sendEmailVerificationNotification();

            $this->audit->record('hr.add', $actor, $profile, null, $profile->toArray());
            return $profile;
        });
    }

    public function suspend(HrProfile $profile, User $actor, ?string $reason = null): HrProfile
    {
        return DB::transaction(function () use ($profile, $actor, $reason) {
            $before = $profile->toArray();
            $profile->update(['status' => 'suspended']);
            $this->audit->record('hr.suspend', $actor, $profile, $before, $profile->fresh()->toArray(),
                properties: ['reason' => $reason]);
            return $profile->refresh();
        });
    }

    public function reinstate(HrProfile $profile, User $actor): HrProfile
    {
        return DB::transaction(function () use ($profile, $actor) {
            $before = $profile->toArray();
            $profile->update(['status' => 'active', 'revoked_at' => null]);
            // Re-attach the role if it was detached during prior revoke.
            $this->assignCompanyRole($profile->user, RoleSlug::Hr, $profile->company, $actor);
            $this->audit->record('hr.reinstate', $actor, $profile, $before, $profile->fresh()->toArray());
            return $profile->refresh();
        });
    }

    /** Promote a Standard HR to Head HR. */
    public function promote(HrProfile $profile, User $actor): HeadHrProfile
    {
        return DB::transaction(function () use ($profile, $actor) {
            $head = $this->appointHeadHr($profile->company, $profile->user, $actor);

            $before = $profile->toArray();
            $profile->update(['status' => 'revoked', 'revoked_at' => now()]);

            $profile->user->roles()
                ->wherePivot('company_id', $profile->company_id)
                ->detach(Role::where('slug', RoleSlug::Hr->value)->value('id'));

            $this->audit->record('hr.promote', $actor, $profile, $before, $profile->fresh()->toArray());
            return $head;
        });
    }

    private function assignCompanyRole(User $user, RoleSlug $slug, Company $company, User $actor): void
    {
        $role = Role::where('slug', $slug->value)->firstOrFail();
        if (!$user->roles()->where('roles.id', $role->id)->wherePivot('company_id', $company->id)->exists()) {
            $user->roles()->attach($role->id, [
                'company_id'  => $company->id,
                'assigned_at' => now(),
                'assigned_by' => $actor->id,
            ]);
        }
    }
}
