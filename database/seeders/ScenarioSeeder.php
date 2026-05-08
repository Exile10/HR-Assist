<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Experience\ExperienceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One curated account per real-world scenario, so reviewers can sign in and
 * exercise every flow without hunting through bulk data.
 *
 *   php artisan migrate:fresh --seed
 *   php artisan db:seed --class=Database\\Seeders\\ScenarioSeeder
 */
class ScenarioSeeder extends Seeder
{
    public const PASSWORD = 'Demo!Pass2026';

    public function run(): void
    {
        $this->call([PermissionSeeder::class, RoleSeeder::class]);

        $hash  = Hash::make(self::PASSWORD);
        $admin = $this->ensureAdmin($hash);

        DB::transaction(function () use ($hash, $admin) {
            // ---- companies (independent of each other) ----------------
            $acme    = $this->company('Acme Ltd',     'KE-SCN-0001');
            $globex  = $this->company('Globex Corp',  'KE-SCN-0002');
            $initech = $this->company('Initech Inc',  'KE-SCN-0003');

            // departments
            $acmeEng  = Department::firstOrCreate(['company_id' => $acme->id, 'name' => 'Engineering'], ['code' => 'ENG', 'is_active' => true]);
            $globexFi = Department::firstOrCreate(['company_id' => $globex->id, 'name' => 'Finance'],   ['code' => 'FIN', 'is_active' => true]);
            $iniSales = Department::firstOrCreate(['company_id' => $initech->id, 'name' => 'Sales'],   ['code' => 'SAL', 'is_active' => true]);

            $roles = Role::pluck('id', 'slug');

            // ============================================================
            // HR ACCOUNTS
            // ============================================================

            // 1) Head HR at one company only
            $headOne = $this->user('head.acme@hrassist.local', 'Helena', 'Otieno', '70000010', $hash);
            $this->giveRole($headOne, RoleSlug::HeadHr, $acme->id, $admin);
            HeadHrProfile::firstOrCreate(['user_id' => $headOne->id, 'company_id' => $acme->id],
                ['appointed_by' => $admin->id, 'appointed_at' => now()->subYear(), 'status' => 'active']);

            // 2) Head HR at A AND Standard HR at B (multi-company, mixed tier)
            $headMulti = $this->user('head.multi@hrassist.local', 'Hadiya', 'Mbugua', '70000011', $hash);
            $this->giveRole($headMulti, RoleSlug::HeadHr, $globex->id, $admin);
            HeadHrProfile::firstOrCreate(['user_id' => $headMulti->id, 'company_id' => $globex->id],
                ['appointed_by' => $admin->id, 'appointed_at' => now()->subMonths(8), 'status' => 'active']);
            $this->giveRole($headMulti, RoleSlug::Hr, $initech->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $headMulti->id, 'company_id' => $initech->id],
                ['department_id' => $iniSales->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(2)]);

            // 3) Standard HR at one company only
            $hrOne = $this->user('hr.acme@hrassist.local', 'Henry', 'Karanja', '70000012', $hash);
            $this->giveRole($hrOne, RoleSlug::Hr, $acme->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $hrOne->id, 'company_id' => $acme->id],
                ['department_id' => $acmeEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(6)]);

            // 4) Standard HR at TWO companies simultaneously
            $hrMulti = $this->user('hr.multi@hrassist.local', 'Hilda', 'Wairimu', '70000013', $hash);
            $this->giveRole($hrMulti, RoleSlug::Hr, $acme->id, $admin);
            $this->giveRole($hrMulti, RoleSlug::Hr, $initech->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $hrMulti->id, 'company_id' => $acme->id],
                ['department_id' => $acmeEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(4)]);
            HrProfile::firstOrCreate(['user_id' => $hrMulti->id, 'company_id' => $initech->id],
                ['department_id' => $iniSales->id, 'job_title' => 'HR Lead',   'status' => 'active', 'appointed_at' => now()->subMonths(3)]);

            // ============================================================
            // EMPLOYEE ACCOUNTS
            // ============================================================

            // 5) Verified employee with linked account + work history
            $empVerified = $this->user('emp.verified@hrassist.local', 'Asha', 'Mwangi', '12345678', $hash);
            $empVerified->forceFill([
                'national_id_status' => 'verified',
                'national_id_verified_at' => now()->subWeek(),
            ])->save();
            $this->giveRole($empVerified, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345678', 'Asha', 'Mwangi', 'verified', $empVerified->id);

            // 6) Unverified employee (account exists, NID set, no proof yet)
            $empUnverified = $this->user('emp.unverified@hrassist.local', 'Brian', 'Achieng', '12345679', $hash);
            $this->giveRole($empUnverified, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345679', 'Brian', 'Achieng', 'unverified');

            // 7) Pending claim (uploaded photo, awaiting admin)
            $empPending = $this->user('emp.pending@hrassist.local', 'Cindy', 'Otieno', '12345680', $hash);
            $empPending->forceFill(['national_id_status' => 'pending'])->save();
            $this->giveRole($empPending, RoleSlug::Employee, null, $admin);
            $pendingEmp = $this->ensureCanonicalEmployee('12345680', 'Cindy', 'Otieno', 'pending');
            EmployeeProfile::firstOrCreate(
                ['employee_id' => $pendingEmp->id, 'user_id' => $empPending->id],
                ['claimed_at' => now()->subDays(2), 'claim_status' => 'pending']
            );

            // 8) Rejected claim (so you can see the rejection state + retry UI)
            $empRejected = $this->user('emp.rejected@hrassist.local', 'David', 'Kibet', '12345681', $hash);
            $empRejected->forceFill([
                'national_id_status' => 'rejected',
                'national_id_rejection_reason' => 'Photo was blurry — please re-upload a clearer image showing the ID number.',
            ])->save();
            $this->giveRole($empRejected, RoleSlug::Employee, null, $admin);
            $rejEmp = $this->ensureCanonicalEmployee('12345681', 'David', 'Kibet', 'failed');
            EmployeeProfile::firstOrCreate(
                ['employee_id' => $rejEmp->id, 'user_id' => $empRejected->id],
                ['claimed_at' => now()->subWeek(), 'claim_status' => 'rejected']
            );

            // 9) Employee with no NID linked yet
            $empNoId = $this->user('emp.noid@hrassist.local', 'Eve', 'Njeri', null, $hash);
            $this->giveRole($empNoId, RoleSlug::Employee, null, $admin);

            // 10) Employee currently working at TWO companies simultaneously
            $empMulti = $this->user('emp.multi@hrassist.local', 'Faith', 'Wanjiku', '12345682', $hash);
            $empMulti->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empMulti, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345682', 'Faith', 'Wanjiku', 'verified', $empMulti->id);

            // 11) Employee re-hired by Acme after a stint at Globex (sequential)
            $empRehired = $this->user('emp.rehired@hrassist.local', 'Grace', 'Auma', '12345683', $hash);
            $empRehired->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empRehired, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345683', 'Grace', 'Auma', 'verified', $empRehired->id);

            // 12) Employee with a TERMINATED job (so reviewers can see termination)
            $empTerm = $this->user('emp.terminated@hrassist.local', 'Ian', 'Kamau', '12345684', $hash);
            $empTerm->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empTerm, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345684', 'Ian', 'Kamau', 'verified', $empTerm->id);

            // ============================================================
            // UNLINKED CANONICAL EMPLOYEES (no account yet)
            // ============================================================
            $orphan1 = $this->ensureCanonicalEmployee('22000001', 'Joy', 'Cheruiyot', 'verified');
            $orphan2 = $this->ensureCanonicalEmployee('22000002', 'Kelvin', 'Onyango', 'unverified');

            // ============================================================
            // WORK EXPERIENCES + TERMINATIONS
            // ============================================================
            /** @var ExperienceService $svc */
            $svc = app(ExperienceService::class);

            // Asha — 2 sequential jobs (Globex then Acme, current)
            $this->addExp($svc, $globex, $hrMulti, '12345678', 'Asha', 'Mwangi',
                'Junior Developer', '2021-01-04', '2023-02-25');
            $this->addExp($svc, $acme,   $hrOne,   '12345678', 'Asha', 'Mwangi',
                'Backend Engineer', '2023-03-01', null);

            // Faith — currently at TWO companies simultaneously
            $this->addExp($svc, $acme,   $hrOne,   '12345682', 'Faith', 'Wanjiku',
                'Tech Lead',     '2024-01-01', null);
            $this->addExp($svc, $initech, $hrMulti, '12345682', 'Faith', 'Wanjiku',
                'Consultant',    '2025-09-01', null);

            // Grace — left Globex, came back to Acme, then re-employed at Acme later
            $this->addExp($svc, $globex, $hrMulti, '12345683', 'Grace', 'Auma',
                'Analyst',       '2019-04-01', '2020-12-31');
            $first = $this->addExp($svc, $acme, $hrOne, '12345683', 'Grace', 'Auma',
                'Senior Analyst', '2021-06-01', '2023-08-31');
            // re-hired at Acme after a gap
            $this->addExp($svc, $acme,   $hrOne,   '12345683', 'Grace', 'Auma',
                'Lead Analyst',  '2024-04-01', null);

            // Ian — terminated job at Acme
            $ianExp = $this->addExp($svc, $acme, $hrOne, '12345684', 'Ian', 'Kamau',
                'Marketing Manager', '2022-06-01', null);
            if ($ianExp && $ianExp->status === 'finalized') {
                $svc->terminate($ianExp, $hrOne, [
                    'termination_date'    => now()->subWeeks(3)->toDateString(),
                    'termination_type'    => 'resignation',
                    'reason'              => 'Voluntary departure to a non-HR-Assist company.',
                    'eligible_for_rehire' => true,
                ]);
            }

            // Brian (unverified user) — has work history under his NID even
            // though he hasn't claimed it yet
            $this->addExp($svc, $globex, $hrMulti, '12345679', 'Brian', 'Achieng',
                'Accountant',    '2022-09-01', null);

            // Orphan canonical employees — they have history but no account
            $this->addExp($svc, $acme, $hrOne, '22000001', 'Joy', 'Cheruiyot',
                'QA Engineer', '2021-08-01', null);
            $this->addExp($svc, $globex, $hrMulti, '22000002', 'Kelvin', 'Onyango',
                'Junior Sales',     '2020-02-01', '2022-04-30');
            $this->addExp($svc, $initech, $hrMulti, '22000002', 'Kelvin', 'Onyango',
                'Account Executive','2022-05-15', null);
        });

        $this->printSummary();
    }

    /* ---------------------------------------------------------------- */

    private function ensureAdmin(string $hash): User
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@hrassist.local'],
            [
                'first_name' => 'System', 'last_name' => 'Administrator',
                'password' => $hash, 'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
        $role = Role::where('slug', RoleSlug::SystemAdmin->value)->first();
        if ($role && !$admin->roles()->where('roles.id', $role->id)->exists()) {
            $admin->roles()->attach($role->id, ['assigned_at' => now()]);
        }
        return $admin;
    }

    private function company(string $name, string $reg): Company
    {
        return Company::updateOrCreate(
            ['registration_number' => $reg],
            [
                'uuid'        => (string) Str::uuid(),
                'legal_name'  => $name,
                'industry'    => 'Tech',
                'country'     => 'KE',
                'city'        => 'Nairobi',
                'contact_email' => Str::slug($name) . '@example.com',
                'status'      => 'active',
                'verified_at' => now()->toDateString(),
            ]
        );
    }

    private function user(string $email, string $first, string $last, ?string $nid, string $hash): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'first_name'        => $first,
                'last_name'         => $last,
                'national_id'       => $nid,
                'password'          => $hash,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
    }

    private function giveRole(User $user, RoleSlug $slug, ?int $companyId, User $assignedBy): void
    {
        $role = Role::where('slug', $slug->value)->firstOrFail();
        DB::table('role_user')->insertOrIgnore([
            'role_id'     => $role->id,
            'user_id'     => $user->id,
            'company_id'  => $companyId,
            'assigned_at' => now(),
            'assigned_by' => $assignedBy->id,
        ]);
    }

    private function ensureCanonicalEmployee(string $nid, string $first, string $last, string $status, ?int $userId = null): Employee
    {
        $emp = Employee::firstOrCreate(
            ['national_id' => $nid],
            [
                'first_name' => $first, 'last_name' => $last,
                'verification_status' => $status,
                'verified_at' => $status === 'verified' ? now() : null,
            ]
        );
        if ($userId) {
            EmployeeProfile::firstOrCreate(
                ['employee_id' => $emp->id, 'user_id' => $userId],
                [
                    'claimed_at' => now(),
                    'claim_status' => $status === 'verified' ? 'verified' : 'pending',
                ]
            );
        }
        return $emp;
    }

    private function addExp(ExperienceService $svc, Company $company, User $hr, string $nid, string $first, string $last, string $title, string $start, ?string $end)
    {
        // Idempotent: skip if already present
        $existing = \App\Models\WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $nid)
            ->where('start_date', $start)
            ->first();
        if ($existing) return $existing;

        try {
            return $svc->create($company, $hr, [
                'national_id'      => $nid,
                'first_name'       => $first,
                'last_name'        => $last,
                'job_title'        => $title,
                'employment_type'  => 'full_time',
                'start_date'       => $start,
                'end_date'         => $end,
                'employment_status'=> $end ? 'ended' : 'active',
                'responsibilities' => 'Seeded scenario record.',
                'skills'           => ['php', 'laravel'],
                'supervisor_name'  => 'M. Kamau',
                'location'         => 'Nairobi',
            ]);
        } catch (\Throwable $e) {
            // self-experience block (HR's NID matches employee's) — skip
            return null;
        }
    }

    private function printSummary(): void
    {
        $rows = [
            ['Admin',                 'admin@hrassist.local',            'system_admin',     'Full system override'],
            ['Head HR (1 company)',   'head.acme@hrassist.local',        'head_hr',          'Head HR @ Acme Ltd'],
            ['Head HR + HR (multi)',  'head.multi@hrassist.local',       'head_hr + hr',     'Head HR @ Globex, Standard HR @ Initech'],
            ['Standard HR (1 co.)',   'hr.acme@hrassist.local',          'hr',               'HR @ Acme. NID 70000012 — try recording for own NID to see the self-block'],
            ['Standard HR (multi)',   'hr.multi@hrassist.local',         'hr',               'HR @ Acme + Initech. Use the company switcher in the sidebar'],
            ['Verified employee',     'emp.verified@hrassist.local',     'employee',         'NID 12345678, locked. 2 jobs (Globex → Acme, current)'],
            ['Unverified employee',   'emp.unverified@hrassist.local',   'employee',         'NID 12345679 set but unverified. Has 1 active job (Globex)'],
            ['Pending ID claim',      'emp.pending@hrassist.local',      'employee',         'NID 12345680. Photo submitted, awaiting admin review (see /admin/identity-claims)'],
            ['Rejected ID claim',     'emp.rejected@hrassist.local',     'employee',         'NID 12345681. Last claim rejected; can resubmit'],
            ['No NID linked',         'emp.noid@hrassist.local',         'employee',         'Account exists, no NID. /me prompts to link'],
            ['Multi-company employee','emp.multi@hrassist.local',        'employee',         'NID 12345682. Currently active at Acme + Initech simultaneously'],
            ['Re-hired employee',     'emp.rehired@hrassist.local',      'employee',         'NID 12345683. Acme → Globex → Acme (re-employment)'],
            ['Terminated employee',   'emp.terminated@hrassist.local',   'employee',         'NID 12345684. One terminated record (resignation)'],
        ];

        $this->command?->newLine();
        $this->command?->info('Scenario accounts seeded.   Password for ALL: ' . self::PASSWORD);
        $this->command?->newLine();

        $w1 = max(array_map(fn ($r) => strlen($r[0]), $rows)) + 2;
        $w2 = max(array_map(fn ($r) => strlen($r[1]), $rows)) + 2;
        $w3 = max(array_map(fn ($r) => strlen($r[2]), $rows)) + 2;

        foreach ($rows as $r) {
            $this->command?->line(sprintf('  %-' . $w1 . 's%-' . $w2 . 's%-' . $w3 . 's%s',
                $r[0], $r[1], $r[2], $r[3]));
        }

        $this->command?->newLine();
        $this->command?->line('Unlinked canonical employees (no account, but have work history):');
        $this->command?->line('  NID 22000001  Joy Cheruiyot   — 1 active job at Acme');
        $this->command?->line('  NID 22000002  Kelvin Onyango  — 2 jobs (Globex terminated, Initech active)');
        $this->command?->newLine();

        $this->command?->line('Suggested test paths:');
        $this->command?->line('  · Sign in as hr.acme@ → /hr/experiences/active → Terminate any active job');
        $this->command?->line('  · Sign in as hr.multi@ → use the sidebar company switcher to flip between Acme and Initech');
        $this->command?->line('  · Sign in as admin@ → /admin/identity-claims → review the pending claim from emp.pending@');
        $this->command?->line('  · Sign in as emp.verified@ → see your history at /me, raise a dispute, lock NID is greyed out');
        $this->command?->line('  · Sign in as emp.noid@ → /profile → submit an ID photo (any image works in dev)');
        $this->command?->line('  · As hr.acme@, search NID 22000002 — full multi-company history with a termination');
    }
}
