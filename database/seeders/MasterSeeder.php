<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Department;
use App\Models\Dispute;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\FraudFlag;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkExperience;
use App\Services\Experience\ExperienceService;
use App\Services\Hr\HrService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One seeder, every scenario. Superset of the older ScenarioSeeder + bulk
 * volume similar to ExtremeSeeder, plus a handful of new edge cases:
 *   - revoked Head HR (auto-terminated tenure record)
 *   - freshly-promoted Head HR with an unfinalized auto-draft
 *   - HR at Co A who is also a long-time employee at Co B
 *   - account with 2FA already enabled (recovery code provided)
 *   - employee with disputes in every state (open, under review, upheld, rejected)
 *   - suspended user
 *   - soft-deleted account that left work history behind
 *
 * Run:
 *   php artisan migrate:fresh
 *   php artisan db:seed --class=Database\\Seeders\\MasterSeeder
 */
class MasterSeeder extends Seeder
{
    public const PASSWORD = 'Demo!Pass2026';

    /** Plaintext TOTP secret for the pre-enabled 2FA test account. Scan into
     *  any authenticator app (Google Authenticator, 1Password, Authy) to
     *  generate live codes — or use the recovery codes printed below. */
    public const TFA_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
    public const TFA_RECOVERY_CODES = [
        'aaaaa-bbbbb', 'ccccc-ddddd', 'eeeee-fffff',
        'ggggg-hhhhh', 'iiiii-jjjjj', 'kkkkk-lllll',
        'mmmmm-nnnnn', 'ooooo-ppppp',
    ];

    public function run(): void
    {
        $this->call([PermissionSeeder::class, RoleSeeder::class]);

        $hash  = Hash::make(self::PASSWORD);
        $admin = $this->ensureAdmin($hash);
        $faker = \Faker\Factory::create('en_GB');
        $faker->seed(20260508);

        DB::transaction(function () use ($hash, $admin, $faker) {

            // ============================================================
            // 1. Companies (named + bulk)
            // ============================================================
            $acme     = $this->company('Acme Ltd',         'KE-MS-0001');
            $globex   = $this->company('Globex Corp',      'KE-MS-0002');
            $initech  = $this->company('Initech Inc',      'KE-MS-0003');
            $umbrella = $this->company('Umbrella Co',      'KE-MS-0004');
            $stark    = $this->company('Stark Industries', 'KE-MS-0005');

            $randomCos = [];
            for ($i = 0; $i < 10; $i++) {
                $randomCos[] = $this->company($faker->unique()->company(), 'KE-MS-' . sprintf('%04d', $i + 100));
            }
            $allCos = array_merge([$acme, $globex, $initech, $umbrella, $stark], $randomCos);

            // Departments per named company
            $acmeEng  = Department::firstOrCreate(['company_id' => $acme->id, 'name' => 'Engineering'],   ['code' => 'ENG', 'is_active' => true]);
            $acmeOps  = Department::firstOrCreate(['company_id' => $acme->id, 'name' => 'Operations'],    ['code' => 'OPS', 'is_active' => true]);
            $globexFi = Department::firstOrCreate(['company_id' => $globex->id, 'name' => 'Finance'],    ['code' => 'FIN', 'is_active' => true]);
            $iniSales = Department::firstOrCreate(['company_id' => $initech->id, 'name' => 'Sales'],     ['code' => 'SAL', 'is_active' => true]);
            $umbrellaRD = Department::firstOrCreate(['company_id' => $umbrella->id, 'name' => 'R&D'],    ['code' => 'RND', 'is_active' => true]);
            $starkEng = Department::firstOrCreate(['company_id' => $stark->id, 'name' => 'Engineering'], ['code' => 'ENG', 'is_active' => true]);

            // ============================================================
            // 2. HR personas (curated)
            // ============================================================

            // Head HR at one company only
            $headOne = $this->user('head.acme@hrassist.local', 'Helena', 'Otieno', '70000010', $hash);
            $this->giveRole($headOne, RoleSlug::HeadHr, $acme->id, $admin);
            HeadHrProfile::firstOrCreate(['user_id' => $headOne->id, 'company_id' => $acme->id],
                ['appointed_by' => $admin->id, 'appointed_at' => now()->subYear(), 'status' => 'active']);

            // Head HR at A AND Standard HR at B (multi-company, mixed tier)
            $headMulti = $this->user('head.multi@hrassist.local', 'Hadiya', 'Mbugua', '70000011', $hash);
            $this->giveRole($headMulti, RoleSlug::HeadHr, $globex->id, $admin);
            HeadHrProfile::firstOrCreate(['user_id' => $headMulti->id, 'company_id' => $globex->id],
                ['appointed_by' => $admin->id, 'appointed_at' => now()->subMonths(8), 'status' => 'active']);
            $this->giveRole($headMulti, RoleSlug::Hr, $initech->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $headMulti->id, 'company_id' => $initech->id],
                ['department_id' => $iniSales->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(2)]);

            // Standard HR at one company only
            $hrOne = $this->user('hr.acme@hrassist.local', 'Henry', 'Karanja', '70000012', $hash);
            $this->giveRole($hrOne, RoleSlug::Hr, $acme->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $hrOne->id, 'company_id' => $acme->id],
                ['department_id' => $acmeEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(6)]);

            // Standard HR at TWO companies simultaneously
            $hrMulti = $this->user('hr.multi@hrassist.local', 'Hilda', 'Wairimu', '70000013', $hash);
            $this->giveRole($hrMulti, RoleSlug::Hr, $acme->id, $admin);
            $this->giveRole($hrMulti, RoleSlug::Hr, $initech->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $hrMulti->id, 'company_id' => $acme->id],
                ['department_id' => $acmeEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(4)]);
            HrProfile::firstOrCreate(['user_id' => $hrMulti->id, 'company_id' => $initech->id],
                ['department_id' => $iniSales->id, 'job_title' => 'HR Lead',   'status' => 'active', 'appointed_at' => now()->subMonths(3)]);

            // HR who's also a former employee elsewhere
            $hrAlsoEmp = $this->user('hr.alsoemployee@hrassist.local', 'Henrieta', 'Achieng', '70000014', $hash);
            $this->giveRole($hrAlsoEmp, RoleSlug::Hr, $stark->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $hrAlsoEmp->id, 'company_id' => $stark->id],
                ['department_id' => $starkEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(2)]);

            // ============================================================
            // 3. Employee personas (curated)
            // ============================================================

            $empVerified = $this->user('emp.verified@hrassist.local', 'Asha', 'Mwangi', '12345678', $hash);
            $empVerified->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()->subWeek()])->save();
            $this->giveRole($empVerified, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345678', 'Asha', 'Mwangi', 'verified', $empVerified->id);

            $empUnverified = $this->user('emp.unverified@hrassist.local', 'Brian', 'Achieng', '12345679', $hash);
            $this->giveRole($empUnverified, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345679', 'Brian', 'Achieng', 'unverified');

            $empPending = $this->user('emp.pending@hrassist.local', 'Cindy', 'Otieno', '12345680', $hash);
            $empPending->forceFill(['national_id_status' => 'pending'])->save();
            $this->giveRole($empPending, RoleSlug::Employee, null, $admin);
            $pendingEmp = $this->ensureCanonicalEmployee('12345680', 'Cindy', 'Otieno', 'pending');
            EmployeeProfile::firstOrCreate(
                ['employee_id' => $pendingEmp->id, 'user_id' => $empPending->id],
                ['claimed_at' => now()->subDays(2), 'claim_status' => 'pending']
            );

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

            $empNoId = $this->user('emp.noid@hrassist.local', 'Eve', 'Njeri', null, $hash);
            $this->giveRole($empNoId, RoleSlug::Employee, null, $admin);

            $empMulti = $this->user('emp.multi@hrassist.local', 'Faith', 'Wanjiku', '12345682', $hash);
            $empMulti->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empMulti, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345682', 'Faith', 'Wanjiku', 'verified', $empMulti->id);

            $empRehired = $this->user('emp.rehired@hrassist.local', 'Grace', 'Auma', '12345683', $hash);
            $empRehired->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empRehired, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345683', 'Grace', 'Auma', 'verified', $empRehired->id);

            $empTerm = $this->user('emp.terminated@hrassist.local', 'Ian', 'Kamau', '12345684', $hash);
            $empTerm->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empTerm, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345684', 'Ian', 'Kamau', 'verified', $empTerm->id);

            // 2FA pre-enabled
            $emp2fa = $this->user('emp.2fa@hrassist.local', 'Kara', 'Wanjala', '12345685', $hash);
            $emp2fa->forceFill([
                'two_factor_secret'         => Crypt::encryptString(self::TFA_SECRET),
                'two_factor_recovery_codes' => Crypt::encryptString(json_encode(self::TFA_RECOVERY_CODES)),
                'two_factor_confirmed_at'   => now(),
                'national_id_status'        => 'verified',
                'national_id_verified_at'   => now(),
            ])->save();
            $this->giveRole($emp2fa, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345685', 'Kara', 'Wanjala', 'verified', $emp2fa->id);

            // Disputes-rich account
            $empDisputes = $this->user('emp.disputes@hrassist.local', 'Liam', 'Ochieng', '12345686', $hash);
            $empDisputes->forceFill(['national_id_status' => 'verified', 'national_id_verified_at' => now()])->save();
            $this->giveRole($empDisputes, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345686', 'Liam', 'Ochieng', 'verified', $empDisputes->id);

            // Suspended
            $empSuspended = $this->user('emp.suspended@hrassist.local', 'Maya', 'Njoroge', '12345687', $hash);
            $empSuspended->forceFill(['status' => UserStatus::Suspended])->save();
            $this->giveRole($empSuspended, RoleSlug::Employee, null, $admin);

            // Soft-deleted (records survive)
            $empDeleted = $this->user('emp.deleted@hrassist.local', 'Noah', 'Mutiso', '12345688', $hash);
            $this->giveRole($empDeleted, RoleSlug::Employee, null, $admin);
            $this->ensureCanonicalEmployee('12345688', 'Noah', 'Mutiso', 'verified');
            // (We delete this user *after* attaching experiences, below.)

            // ============================================================
            // 4. Unlinked canonical employees (no account, history exists)
            // ============================================================
            $this->ensureCanonicalEmployee('22000001', 'Joy',     'Cheruiyot', 'verified');
            $this->ensureCanonicalEmployee('22000002', 'Kelvin',  'Onyango',   'unverified');
            $this->ensureCanonicalEmployee('22000003', 'Linda',   'Wachira',   'verified');  // long history
            $this->ensureCanonicalEmployee('22000004', 'Mohamed', 'Hassan',    'verified');  // fraud-flagged

            // ============================================================
            // 5. Work experiences via the real service (so audit + integrity hashes get computed)
            // ============================================================
            /** @var ExperienceService $svc */
            $svc = app(ExperienceService::class);

            // Asha — sequential
            $this->addExp($svc, $globex, $hrMulti, '12345678', 'Asha', 'Mwangi', 'Junior Developer', '2021-01-04', '2023-02-25');
            $this->addExp($svc, $acme,   $hrOne,   '12345678', 'Asha', 'Mwangi', 'Backend Engineer', '2023-03-01', null);

            // Faith — concurrent at two companies
            $this->addExp($svc, $acme,    $hrOne,   '12345682', 'Faith', 'Wanjiku', 'Tech Lead',  '2024-01-01', null);
            $this->addExp($svc, $initech, $hrMulti, '12345682', 'Faith', 'Wanjiku', 'Consultant', '2025-09-01', null);

            // Grace — re-employment
            $this->addExp($svc, $globex, $hrMulti, '12345683', 'Grace', 'Auma', 'Analyst',         '2019-04-01', '2020-12-31');
            $this->addExp($svc, $acme,   $hrOne,   '12345683', 'Grace', 'Auma', 'Senior Analyst',  '2021-06-01', '2023-08-31');
            $this->addExp($svc, $acme,   $hrOne,   '12345683', 'Grace', 'Auma', 'Lead Analyst',    '2024-04-01', null);

            // Ian — terminated
            $ianExp = $this->addExp($svc, $acme, $hrOne, '12345684', 'Ian', 'Kamau', 'Marketing Manager', '2022-06-01', null);
            if ($ianExp && $ianExp->status === 'finalized') {
                $svc->terminate($ianExp, $hrOne, [
                    'termination_date' => now()->subWeeks(3)->toDateString(),
                    'termination_type' => 'resignation',
                    'reason'           => 'Voluntary departure to a non-HR-Assist company.',
                ]);
            }

            // Brian (unverified) — has history under his NID even though unclaimed
            $this->addExp($svc, $globex, $hrMulti, '12345679', 'Brian', 'Achieng', 'Accountant', '2022-09-01', null);

            // 2FA user — has work history
            $this->addExp($svc, $stark,  $hrAlsoEmp, '12345685', 'Kara', 'Wanjala', 'Designer',         '2023-04-01', '2024-12-31');
            $this->addExp($svc, $umbrella, $hrMulti, '12345685', 'Kara', 'Wanjala', 'Senior Designer', '2025-01-15', null);

            // HR-also-employee — Henrieta's history at OTHER companies
            $this->addExp($svc, $globex, $hrMulti, '70000014', 'Henrieta', 'Achieng', 'Recruiter',     '2020-02-01', '2024-08-31');
            $this->addExp($svc, $umbrella, $hrMulti, '70000014', 'Henrieta', 'Achieng', 'HR Lead',     '2025-01-15', '2025-12-15');

            // Liam — disputes target
            $liamExp1 = $this->addExp($svc, $acme, $hrOne, '12345686', 'Liam', 'Ochieng', 'Sales Rep',         '2022-03-01', '2023-09-30');
            $liamExp2 = $this->addExp($svc, $globex, $hrMulti, '12345686', 'Liam', 'Ochieng', 'Account Exec',  '2024-01-15', null);

            // Soft-deleted user's history
            $deletedExp = $this->addExp($svc, $globex, $hrMulti, '12345688', 'Noah', 'Mutiso', 'Operator', '2021-08-01', '2024-03-15');

            // Orphan canonical employees
            $this->addExp($svc, $acme,   $hrOne,   '22000001', 'Joy',    'Cheruiyot', 'QA Engineer',         '2021-08-01', null);
            $this->addExp($svc, $globex, $hrMulti, '22000002', 'Kelvin', 'Onyango',   'Junior Sales',         '2020-02-01', '2022-04-30');
            $this->addExp($svc, $initech,$hrMulti, '22000002', 'Kelvin', 'Onyango',   'Account Executive',    '2022-05-15', null);

            // Linda — long history (5 jobs)
            $this->addExp($svc, $globex,   $hrMulti, '22000003', 'Linda', 'Wachira', 'Intern',             '2014-06-01', '2015-05-31');
            $this->addExp($svc, $initech,  $hrMulti, '22000003', 'Linda', 'Wachira', 'Junior Designer',    '2015-07-15', '2018-08-31');
            $this->addExp($svc, $stark,    $hrAlsoEmp, '22000003', 'Linda', 'Wachira', 'Designer',          '2018-10-01', '2021-12-15');
            $this->addExp($svc, $umbrella, $hrMulti, '22000003', 'Linda', 'Wachira', 'Senior Designer',    '2022-02-01', '2024-06-30');
            $this->addExp($svc, $acme,     $hrOne,   '22000003', 'Linda', 'Wachira', 'Design Lead',         '2024-09-01', null);

            // Mohamed — short stints (will get fraud flags)
            $this->addExp($svc, $acme,    $hrOne,   '22000004', 'Mohamed', 'Hassan', 'Junior Engineer', '2024-01-01', '2024-03-15');
            $this->addExp($svc, $globex,  $hrMulti, '22000004', 'Mohamed', 'Hassan', 'Engineer',         '2024-04-01', '2024-06-30');
            $this->addExp($svc, $initech, $hrMulti, '22000004', 'Mohamed', 'Hassan', 'Senior Engineer',  '2024-07-15', null);

            // ============================================================
            // 6. Disputes (every status)
            // ============================================================
            if ($liamExp1) $this->dispute($liamExp1, $empDisputes, $admin, 'Open dispute',                       'open');
            if ($liamExp2) $this->dispute($liamExp2, $empDisputes, $admin, 'I dispute the start date',           'under_review');
            if ($liamExp1) $this->dispute($liamExp1, $empDisputes, $admin, 'My title was Senior Sales Rep',      'upheld',
                                          'Verified against payslips. Title corrected by HR.');
            if ($liamExp2) $this->dispute($liamExp2, $empDisputes, $admin, 'I never worked here',                'rejected',
                                          'NRB confirmed identity match. Dispute rejected.');

            // ============================================================
            // 7. Special flow personas — use HrService so the right side-effects fire
            // ============================================================
            /** @var HrService $hrSvc */
            $hrSvc = app(HrService::class);

            // Revoked Head HR: appoint then replace at Umbrella
            $revokedHead = $this->user('revoked.headhr@hrassist.local', 'Olive', 'Mutua', '70000020', $hash);
            $hrSvc->appointHeadHr($umbrella, $revokedHead, $admin);
            // Replace them with someone else — this auto-terminates Olive's record
            $newHeadUmbrella = $this->user('newhead.umbrella@hrassist.local', 'Pamela', 'Sang', '70000021', $hash);
            $hrSvc->appointHeadHr($umbrella, $newHeadUmbrella, $admin);

            // Recently promoted: a Standard HR at Stark gets promoted RIGHT NOW so
            // they have an unfinalized auto-draft sitting at /hr/my-head-hr-record
            $promotedHrUser = $this->user('promoted.headhr@hrassist.local', 'Quincy', 'Maina', '70000022', $hash);
            $this->giveRole($promotedHrUser, RoleSlug::Hr, $stark->id, $admin);
            HrProfile::firstOrCreate(['user_id' => $promotedHrUser->id, 'company_id' => $stark->id],
                ['department_id' => $starkEng->id, 'job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()->subMonths(2)]);
            // Now promote (revokes any existing Head HR + creates draft for Quincy)
            $existingPromHrProfile = HrProfile::where('user_id', $promotedHrUser->id)->where('company_id', $stark->id)->first();
            if ($existingPromHrProfile) {
                $hrSvc->promote($existingPromHrProfile, $admin);
            }

            // Soft-delete the "deleted" account (after experiences have been recorded)
            EmployeeProfile::where('user_id', $empDeleted->id)->delete();
            $empDeleted->delete();

            // ============================================================
            // 8. Bulk volume (for stress / pagination tests)
            // ============================================================
            $this->seedBulkVolume($faker, $hash, $admin, $allCos);
        });

        $this->printSummary();
    }

    /* ================================================================== */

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
                'first_name'        => $first, 'last_name'         => $last,
                'national_id'       => $nid,   'password'          => $hash,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
    }

    private function giveRole(User $user, RoleSlug $slug, ?int $companyId, User $assignedBy): void
    {
        $role = Role::where('slug', $slug->value)->firstOrFail();
        DB::table('role_user')->insertOrIgnore([
            'role_id' => $role->id, 'user_id' => $user->id, 'company_id' => $companyId,
            'assigned_at' => now(), 'assigned_by' => $assignedBy->id,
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
                    'claimed_at'   => now(),
                    'claim_status' => $status === 'verified' ? 'verified' : 'pending',
                ]
            );
        }
        return $emp;
    }

    private function addExp(ExperienceService $svc, Company $company, User $hr, string $nid, string $first, string $last, string $title, string $start, ?string $end): ?WorkExperience
    {
        $existing = WorkExperience::query()
            ->where('company_id', $company->id)->where('national_id', $nid)
            ->where('start_date', $start)->first();
        if ($existing) return $existing;

        try {
            return $svc->create($company, $hr, [
                'national_id' => $nid,    'first_name' => $first, 'last_name' => $last,
                'job_title'   => $title,  'employment_type' => 'full_time',
                'start_date'  => $start,  'end_date'   => $end,
                'employment_status' => $end ? 'ended' : 'active',
                'responsibilities'  => 'Seeded scenario record. Add custom responsibilities here when testing.',
                'skills'      => ['php', 'laravel', 'mysql'],
                'supervisor_name' => 'M. Kamau',
                'location'    => $company->city,
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function dispute(WorkExperience $exp, User $raiser, User $admin, string $subject, string $status, ?string $resolution = null): void
    {
        $d = Dispute::create([
            'work_experience_id' => $exp->id,
            'raised_by_user_id'  => $raiser->id,
            'subject'            => $subject,
            'description'        => 'Auto-seeded for testing. Status: ' . $status . '. ' . $subject,
            'status'             => $status,
            'reviewed_by'        => in_array($status, ['under_review','upheld','rejected']) ? $admin->id : null,
            'resolution'         => $resolution,
            'resolved_at'        => in_array($status, ['upheld','rejected']) ? now()->subDays(rand(1, 14)) : null,
        ]);
    }

    private function seedBulkVolume($faker, string $hash, User $admin, array $allCos): void
    {
        $now = now();
        $employees = [];

        // 60 bulk employees
        for ($i = 0; $i < 60; $i++) {
            $employees[] = [
                'uuid'                => (string) Str::uuid(),
                'national_id'         => '3' . $faker->unique()->numerify('#######'),
                'first_name'          => $faker->firstName(),
                'last_name'           => $faker->lastName(),
                'date_of_birth'       => $faker->date('Y-m-d', '-25 years'),
                'gender'               => $faker->randomElement(['male','female','undisclosed']),
                'verification_status'  => $faker->randomElement(['verified','unverified']),
                'verified_at'          => $now,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('employees')->insertOrIgnore($employees);

        $empRows = Employee::whereIn('national_id', array_column($employees, 'national_id'))
            ->get(['id', 'national_id', 'first_name', 'last_name']);

        // For each, generate 1-3 experiences across the named companies, bulk insert
        $expRows = []; $secret = (string) config('hr_assist.audit.hash_secret');
        $hrUsers = User::where('email', 'like', 'hr.%@hrassist.local')->orWhere('email','like','head.%@hrassist.local')->get();

        foreach ($empRows as $emp) {
            $jobs   = $faker->numberBetween(1, 3);
            $cursor = Carbon::parse($faker->dateTimeBetween('-8 years', '-5 years'));
            for ($j = 0; $j < $jobs; $j++) {
                $co  = $faker->randomElement($allCos);
                $hr  = $hrUsers->random();
                $end = $j === $jobs - 1 && $faker->boolean(40)
                    ? null
                    : $cursor->copy()->addMonths($faker->numberBetween(8, 30));
                $title = $faker->jobTitle();
                $payload = [
                    'employee_id'         => $emp->id,
                    'national_id'         => $emp->national_id,
                    'full_name_snapshot'  => "{$emp->first_name} {$emp->last_name}",
                    'company_id'          => $co->id,
                    'job_title'           => $title,
                    'employment_type'     => 'full_time',
                    'start_date'          => $cursor->toDateString(),
                    'end_date'            => $end?->toDateString(),
                    'finalized_at'        => $cursor->copy()->addDays(7),
                    'finalized_by'        => $hr->id,
                    'created_by'          => $hr->id,
                ];
                $expRows[] = $payload + [
                    'uuid'              => (string) Str::uuid(),
                    'responsibilities'  => $faker->sentence(12),
                    'skills'            => json_encode($faker->randomElements(['php','laravel','python','sql','aws','docker','kubernetes','figma','react','vue'], $faker->numberBetween(2, 5))),
                    'employment_status' => $end ? 'ended' : 'active',
                    'supervisor_name'   => $faker->name(),
                    'location'          => $co->city,
                    'salary_currency'   => 'KES',
                    'salary_min'        => $faker->numberBetween(60000, 200000),
                    'salary_max'        => $faker->numberBetween(200000, 600000),
                    'status'            => 'finalized',
                    'integrity_hash'    => hash('sha256', json_encode($payload) . $secret),
                    'system_created'    => false,
                    'created_at'        => $cursor->copy()->addDays(7),
                    'updated_at'        => $cursor->copy()->addDays(7),
                ];
                $cursor = $end ? $end->copy()->addMonths($faker->numberBetween(0, 6)) : $cursor->copy()->addYears(2);
                if ($cursor->gt($now)) break;
            }
        }
        foreach (array_chunk($expRows, 200) as $chunk) DB::table('work_experiences')->insert($chunk);

        // Sprinkle a few fraud flags on random recent experiences
        $sample = WorkExperience::query()->inRandomOrder()->limit(40)->get(['id', 'created_by']);
        $codes = [
            ['DUPLICATE_JOB',    'high',     'Overlapping employment recorded for the same employee.'],
            ['SELF_KIN_CREATE',  'medium',   'HR shares a last name with the employee.'],
            ['BURST_CREATE',     'medium',   'Burst experience creation in 24h.'],
            ['DATE_IMPLAUSIBLE', 'low',      'Suspicious start/end dates.'],
            ['NRB_MISMATCH',     'critical', 'NRB-recorded name does not match HR submission.'],
        ];
        $flags = [];
        foreach ($sample as $exp) {
            [$code, $sev, $desc] = $codes[array_rand($codes)];
            $status = $faker->randomElement(['open', 'open', 'investigating', 'dismissed', 'confirmed']);
            $flags[] = [
                'uuid' => (string) Str::uuid(),
                'subject_type' => WorkExperience::class, 'subject_id' => $exp->id,
                'rule_code' => $code, 'severity' => $sev, 'status' => $status,
                'description' => $desc, 'evidence' => json_encode(['actor_id' => $exp->created_by]),
                'resolved_by' => in_array($status, ['confirmed','dismissed']) ? $exp->created_by : null,
                'resolved_at' => in_array($status, ['confirmed','dismissed']) ? $now : null,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        if (!empty($flags)) DB::table('fraud_flags')->insert($flags);
    }

    /* ================================================================== */

    private function printSummary(): void
    {
        $rows = [
            ['SYSTEM',      'Admin',                    'admin@hrassist.local',           '— full system override'],
            ['HR',          'Head HR (1 company)',      'head.acme@hrassist.local',       'Head HR @ Acme'],
            ['HR',          'Head HR + Standard HR',    'head.multi@hrassist.local',      'Head HR @ Globex, Standard HR @ Initech (multi-company switcher)'],
            ['HR',          'Standard HR (1 co.)',      'hr.acme@hrassist.local',         'HR @ Acme. NID 70000012 — try recording for own NID for self-block'],
            ['HR',          'Standard HR (multi)',      'hr.multi@hrassist.local',        'HR @ Acme + Initech. Use sidebar company switcher'],
            ['HR',          'HR who is also employee',  'hr.alsoemployee@hrassist.local', 'HR @ Stark, with own work history at Globex + Umbrella'],
            ['HR EVENTS',   'Revoked Head HR',          'revoked.headhr@hrassist.local',  'Was Head HR @ Umbrella; replaced. Sidebar reads "Employee" now'],
            ['HR EVENTS',   'Replacing Head HR',        'newhead.umbrella@hrassist.local','New Head HR @ Umbrella. Has an auto-created Head HR draft to finalize'],
            ['HR EVENTS',   'Just-promoted Head HR',    'promoted.headhr@hrassist.local', 'Head HR @ Stark (just promoted). Open "My Head HR record" to finalize'],
            ['EMPLOYEE',    'Verified, locked NID',     'emp.verified@hrassist.local',    'NID 12345678. Two jobs (Globex → Acme, current)'],
            ['EMPLOYEE',    'Unverified',               'emp.unverified@hrassist.local',  'NID 12345679. NID set but not verified. 1 active job'],
            ['EMPLOYEE',    'Pending ID claim',         'emp.pending@hrassist.local',     'NID 12345680. Photo submitted; admin can review'],
            ['EMPLOYEE',    'Rejected ID claim',        'emp.rejected@hrassist.local',    'NID 12345681. Last claim rejected; can resubmit'],
            ['EMPLOYEE',    'No NID linked',            'emp.noid@hrassist.local',        'Account exists, no NID. /me prompts to link'],
            ['EMPLOYEE',    'Multi-company employment', 'emp.multi@hrassist.local',       'NID 12345682. Active at Acme + Initech simultaneously'],
            ['EMPLOYEE',    'Re-hired sequentially',    'emp.rehired@hrassist.local',     'NID 12345683. Acme → Globex → Acme'],
            ['EMPLOYEE',    'Has a terminated record',  'emp.terminated@hrassist.local',  'NID 12345684. One terminated job'],
            ['EMPLOYEE',    '2FA pre-enabled',          'emp.2fa@hrassist.local',         'NID 12345685. 2FA already on — see secret + recovery codes below'],
            ['EMPLOYEE',    'Disputes-rich account',    'emp.disputes@hrassist.local',    'NID 12345686. Disputes in every state (open / under-review / upheld / rejected)'],
            ['EMPLOYEE',    'Suspended account',        'emp.suspended@hrassist.local',   'status=suspended. Login blocked'],
            ['EMPLOYEE',    'Soft-deleted (records)',   'emp.deleted@hrassist.local',     'Account deleted. Cannot login. NID 12345688 still has work history visible to HR'],
        ];

        $this->command?->newLine();
        $this->command?->info('MasterSeeder complete. Single password for ALL accounts: ' . self::PASSWORD);
        $this->command?->newLine();

        $w0 = max(array_map(fn ($r) => strlen($r[0]), $rows)) + 2;
        $w1 = max(array_map(fn ($r) => strlen($r[1]), $rows)) + 2;
        $w2 = max(array_map(fn ($r) => strlen($r[2]), $rows)) + 2;

        foreach ($rows as $r) {
            $this->command?->line(sprintf('  %-' . $w0 . 's%-' . $w1 . 's%-' . $w2 . 's%s',
                $r[0], $r[1], $r[2], $r[3]));
        }

        $this->command?->newLine();
        $this->command?->line('Unlinked canonical employees (no account, but searchable by NID):');
        $this->command?->line('  22000001  Joy Cheruiyot     — single active job at Acme');
        $this->command?->line('  22000002  Kelvin Onyango    — Globex (terminated) → Initech (active)');
        $this->command?->line('  22000003  Linda Wachira     — long history (5 jobs across all named companies)');
        $this->command?->line('  22000004  Mohamed Hassan    — short stints; likely fraud-flagged');

        $this->command?->newLine();
        $this->command?->line('2FA test data for emp.2fa@hrassist.local:');
        $this->command?->line('  TOTP secret (paste into authenticator app): ' . self::TFA_SECRET);
        $this->command?->line('  Recovery codes: ' . implode(', ', self::TFA_RECOVERY_CODES));

        $this->command?->newLine();
        $this->command?->line('Volume summary:');
        $this->command?->line(sprintf('  Companies      : %d', Company::count()));
        $this->command?->line(sprintf('  Users          : %d', User::count()));
        $this->command?->line(sprintf('  Employees      : %d', Employee::count()));
        $this->command?->line(sprintf('  Experiences    : %d', WorkExperience::count()));
        $this->command?->line(sprintf('  Disputes       : %d', Dispute::count()));
        $this->command?->line(sprintf('  Fraud flags    : %d', FraudFlag::count()));
    }
}
