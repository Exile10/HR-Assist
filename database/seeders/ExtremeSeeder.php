<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\EmploymentTermination;
use App\Models\FraudFlag;
use App\Models\HeadHrProfile;
use App\Models\HrProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkExperience;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Stress-test fixture. Creates roughly:
 *   - 25 companies
 *   - 25 Head HRs, 250 Standard HRs
 *   - 600 employees with national IDs
 *   - 1,800 work experiences (≈ 30% terminated)
 *   - ~80 disputes
 *   - ~120 fraud flags
 *
 * Bulk-inserted with a single bcrypt hash reused for every user, so the
 * seed runs in ~10 seconds even on a laptop. Audit/activity logs are not
 * back-filled (the chain stays short and verifiable).
 *
 *   php artisan db:seed --class=Database\\Seeders\\ExtremeSeeder
 */
class ExtremeSeeder extends Seeder
{
    public const PASSWORD = 'Demo!Pass2026';

    public function run(): void
    {
        $this->call([PermissionSeeder::class, RoleSeeder::class]);

        $hash    = Hash::make(self::PASSWORD);
        $faker   = \Faker\Factory::create('en_GB');
        $faker->seed(20260507);

        $admin = $this->ensureAdmin($hash);

        $roles = Role::pluck('id', 'slug');

        DB::transaction(function () use ($faker, $hash, $admin, $roles) {
            [$companies, $departments] = $this->seedCompanies($faker, 25);
            $headHrs = $this->seedHeadHrs($companies, $faker, $hash, $admin, $roles);
            $hrs     = $this->seedStandardHrs($companies, $departments, $faker, $hash, $admin, $headHrs, $roles);
            $employees = $this->seedEmployees($faker, 600);
            $this->seedEmployeeAccounts($employees, $faker, $hash, $admin, $roles, ratio: 0.35);
            $this->seedExperiences($companies, $departments, $employees, $hrs, $faker);
            $this->seedFraudFlags($faker);
            $this->seedConvenienceAliases($hash, $admin, $roles, $companies, $headHrs, $hrs);
        });

        $this->command?->info('ExtremeSeeder complete.');
        $this->command?->line('  Companies      : ' . Company::count());
        $this->command?->line('  Users          : ' . User::count());
        $this->command?->line('  Employees      : ' . Employee::count());
        $this->command?->line('  Experiences    : ' . WorkExperience::count());
        $this->command?->line('  Terminations   : ' . EmploymentTermination::count());
        $this->command?->line('  Fraud flags    : ' . FraudFlag::count());
        $this->command?->newLine();
        $this->command?->line('All users share password: ' . self::PASSWORD);
        $this->command?->newLine();
        $this->command?->line('Easy logins:');
        $this->command?->line('  Admin       : admin@hrassist.local');
        $this->command?->line('  Head HR     : headhr@hrassist.local');
        $this->command?->line('  Standard HR : hr@hrassist.local');
        $this->command?->line('  Employee    : employee@hrassist.local   (verified, NID 12345678)');
        $this->command?->newLine();
        $this->command?->line('Or browse the full seeded set:');
        $sampleHead = HeadHrProfile::with(['user', 'company'])->first();
        $sampleHr   = HrProfile::with(['user', 'company'])->first();
        $sampleEmp  = User::where('email', 'like', 'employee+%@hrassist.local')->first();
        if ($sampleHead) $this->command?->line(sprintf('  Head HR     : %s   (@ %s)', $sampleHead->user->email, $sampleHead->company->legal_name));
        if ($sampleHr)   $this->command?->line(sprintf('  Standard HR : %s   (@ %s)', $sampleHr->user->email,   $sampleHr->company->legal_name));
        if ($sampleEmp)  $this->command?->line(sprintf('  Employee    : %s', $sampleEmp->email));

        $this->command?->newLine();
        $this->command?->line('Sample National IDs to test verification search:');
        $this->command?->line('  LINKED (have a user account that can sign in):');

        $linked = DB::table('employee_profiles')
            ->join('employees', 'employees.id', '=', 'employee_profiles.employee_id')
            ->join('users',     'users.id',     '=', 'employee_profiles.user_id')
            ->select('employees.national_id', 'employees.first_name', 'employees.last_name', 'users.email')
            ->limit(5)->get();
        foreach ($linked as $row) {
            $this->command?->line(sprintf('    %s   %s %s   <%s>',
                $row->national_id, $row->first_name, $row->last_name, $row->email));
        }

        $this->command?->line('  UNLINKED (records exist but no claimed user account):');
        $unlinked = DB::table('employees')
            ->leftJoin('employee_profiles', 'employee_profiles.employee_id', '=', 'employees.id')
            ->whereNull('employee_profiles.id')
            ->whereExists(fn ($q) => $q->selectRaw(1)->from('work_experiences')
                ->whereColumn('work_experiences.employee_id', 'employees.id'))
            ->select('employees.national_id', 'employees.first_name', 'employees.last_name')
            ->limit(5)->get();
        foreach ($unlinked as $row) {
            $this->command?->line(sprintf('    %s   %s %s',
                $row->national_id, $row->first_name, $row->last_name));
        }
    }

    /* ------------------------------------------------------------------ */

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

    private function seedCompanies($faker, int $n): array
    {
        $industries = ['Tech', 'Finance', 'Health', 'Logistics', 'Retail', 'Energy', 'Education', 'Telecom', 'Media', 'Manufacturing'];
        $cities     = ['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret', 'Thika'];
        $companies = [];
        for ($i = 0; $i < $n; $i++) {
            $name = $faker->unique()->company();
            $companies[] = Company::create([
                'uuid'                => (string) Str::uuid(),
                'legal_name'          => $name,
                'trading_name'        => $faker->boolean(30) ? Str::title($faker->word()) : null,
                'registration_number' => 'KE-' . $faker->unique()->numerify('########'),
                'tax_id'              => 'P' . $faker->unique()->numerify('#########') . 'A',
                'industry'            => $faker->randomElement($industries),
                'country'             => 'KE',
                'city'                => $faker->randomElement($cities),
                'address'             => $faker->streetAddress(),
                'contact_email'       => 'hello@' . Str::slug($name) . '.example',
                'contact_phone'       => '+2547' . $faker->numerify('########'),
                'website'             => 'https://' . Str::slug($name) . '.example',
                'status'              => 'active',
                'verified_at'         => now()->subDays($faker->numberBetween(30, 800))->toDateString(),
            ]);
        }

        $departments = [];
        $deptNames = ['Engineering', 'Operations', 'Finance', 'People & Culture', 'Sales', 'Customer Success', 'Legal'];
        foreach ($companies as $c) {
            foreach ($faker->randomElements($deptNames, $faker->numberBetween(2, 5)) as $dn) {
                $departments[] = Department::create([
                    'company_id' => $c->id,
                    'name'       => $dn,
                    'code'       => strtoupper(Str::substr($dn, 0, 3)),
                    'is_active'  => true,
                ]);
            }
        }

        return [$companies, $departments];
    }

    private function seedHeadHrs(array $companies, $faker, string $hash, User $admin, $roles): array
    {
        $headHrs = [];
        foreach ($companies as $c) {
            $email = sprintf('headhr+%d@hrassist.local', $c->id);
            $u = User::create([
                'uuid'              => (string) Str::uuid(),
                'first_name'        => $faker->firstName(),
                'last_name'         => $faker->lastName(),
                'email'             => $email,
                'phone'             => '+2547' . $faker->numerify('########'),
                'national_id'       => '7' . $faker->unique()->numerify('#######'),
                'password'          => $hash,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]);
            DB::table('role_user')->insertOrIgnore([
                'role_id' => $roles[RoleSlug::HeadHr->value],
                'user_id' => $u->id,
                'company_id' => $c->id,
                'assigned_at' => now(),
                'assigned_by' => $admin->id,
            ]);
            HeadHrProfile::create([
                'user_id'      => $u->id,
                'company_id'   => $c->id,
                'appointed_by' => $admin->id,
                'appointed_at' => now()->subMonths($faker->numberBetween(3, 18)),
                'status'       => 'active',
            ]);
            $headHrs[$c->id] = $u;
        }
        return $headHrs;
    }

    private function seedStandardHrs(array $companies, array $departments, $faker, string $hash, User $admin, array $headHrs, $roles): array
    {
        $hrs = [];
        $deptByCo = collect($departments)->groupBy('company_id');
        foreach ($companies as $c) {
            $count = $faker->numberBetween(6, 14);
            for ($i = 0; $i < $count; $i++) {
                $email = sprintf('hr+%d-%d@hrassist.local', $c->id, $i + 1);
                $u = User::create([
                    'uuid'              => (string) Str::uuid(),
                    'first_name'        => $faker->firstName(),
                    'last_name'         => $faker->lastName(),
                    'email'             => $email,
                    'phone'             => '+2547' . $faker->numerify('########'),
                    'national_id'       => '7' . $faker->unique()->numerify('#######'),
                    'password'          => $hash,
                    'status'            => UserStatus::Active,
                    'email_verified_at' => now(),
                ]);
                DB::table('role_user')->insertOrIgnore([
                    'role_id'     => $roles[RoleSlug::Hr->value],
                    'user_id'     => $u->id,
                    'company_id'  => $c->id,
                    'assigned_at' => now(),
                    'assigned_by' => $headHrs[$c->id]->id,
                ]);
                $dept = $deptByCo[$c->id]->random();
                HrProfile::create([
                    'user_id'       => $u->id,
                    'company_id'    => $c->id,
                    'department_id' => $dept->id,
                    'staff_number'  => sprintf('HR-%03d', $i + 1),
                    'job_title'     => $faker->randomElement(['HR Officer', 'HR Manager', 'Recruiter', 'People Partner']),
                    'status'        => 'active',
                    'appointed_by'  => $headHrs[$c->id]->id,
                    'appointed_at'  => now()->subMonths($faker->numberBetween(1, 12)),
                ]);
                $hrs[$c->id][] = $u;
            }
        }
        return $hrs;
    }

    private function seedEmployees($faker, int $n): array
    {
        $rows = [];
        $now  = now();
        for ($i = 0; $i < $n; $i++) {
            $first = $faker->firstName();
            $last  = $faker->lastName();
            $rows[] = [
                'uuid'                => (string) Str::uuid(),
                'national_id'         => $faker->unique()->numerify('1#######'),
                'first_name'          => $first,
                'last_name'           => $last,
                'middle_name'         => $faker->boolean(40) ? $faker->firstName() : null,
                'date_of_birth'       => $faker->date('Y-m-d', '-22 years'),
                'gender'              => $faker->randomElement(['male','female','undisclosed']),
                'verification_status' => $faker->randomElement(['unverified','verified','pending']),
                'verified_at'         => $now,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
        }

        // Chunked insert for speed
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('employees')->insert($chunk);
        }

        return Employee::whereIn('national_id', array_column($rows, 'national_id'))
            ->get(['id', 'national_id', 'first_name', 'last_name'])->all();
    }

    private function seedEmployeeAccounts(array $employees, $faker, string $hash, User $admin, $roles, float $ratio): void
    {
        $sample = $faker->randomElements($employees, (int) round(count($employees) * $ratio));
        foreach ($sample as $i => $e) {
            $email = sprintf('employee+%d@hrassist.local', $i + 1);
            $user = User::create([
                'uuid'              => (string) Str::uuid(),
                'first_name'        => $e->first_name,
                'last_name'         => $e->last_name,
                'email'             => $email,
                'national_id'       => $e->national_id,
                'password'          => $hash,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]);
            DB::table('role_user')->insertOrIgnore([
                'role_id'     => $roles[RoleSlug::Employee->value],
                'user_id'     => $user->id,
                'company_id'  => null,
                'assigned_at' => now(),
                'assigned_by' => $admin->id,
            ]);
            EmployeeProfile::create([
                'employee_id'  => $e->id,
                'user_id'      => $user->id,
                'claimed_at'   => now(),
                'claim_status' => 'verified',
            ]);
        }
    }

    private function seedExperiences(array $companies, array $departments, array $employees, array $hrs, $faker): void
    {
        $jobTitles = ['Backend Engineer','Frontend Engineer','SRE','Data Analyst','Product Manager','Designer','HR Officer','Sales Rep','Account Executive','Customer Success Mgr','Accountant','Operations Lead','QA Engineer','Marketing Specialist','Legal Counsel','Recruiter','DevOps Engineer','Mobile Engineer','Security Engineer','Tech Lead'];
        $types = ['full_time','full_time','full_time','contract','part_time','consultant'];
        $skillsBank = ['php','laravel','mysql','redis','docker','python','sql','tableau','figma','react','vue','aws','kubernetes','rust','go','java','c#','typescript','tailwindcss','linux','azure','ml','pandas','airflow'];
        $deptByCo = collect($departments)->groupBy('company_id');
        $now = now();
        $rows = [];
        $statusRows = [];
        $terminations = [];
        $secret = (string) config('hr_assist.audit.hash_secret');

        foreach ($employees as $emp) {
            $jobsCount = $faker->numberBetween(1, 5);
            $cursor = Carbon::parse($faker->dateTimeBetween('-12 years', '-8 years'));

            for ($j = 0; $j < $jobsCount; $j++) {
                $company = $faker->randomElement($companies);
                $hr      = $faker->randomElement($hrs[$company->id]);
                $dept    = $deptByCo[$company->id]->random();
                $title   = $faker->randomElement($jobTitles);
                $type    = $faker->randomElement($types);
                $start   = (clone $cursor);
                $isLast  = $j === $jobsCount - 1;
                $tenure  = $faker->numberBetween(8, 48); // months
                $end     = $isLast && $faker->boolean(60) ? null : (clone $start)->addMonths($tenure);
                $cursor  = $end ? (clone $end)->addMonths($faker->numberBetween(0, 4)) : $cursor->copy()->addYears(2);
                if ($cursor->gt($now)) break;

                $terminated = $end && $faker->boolean(70);
                $status     = $terminated ? 'terminated' : 'finalized';

                $payload = [
                    'employee_id'         => $emp->id,
                    'national_id'         => $emp->national_id,
                    'full_name_snapshot'  => "{$emp->first_name} {$emp->last_name}",
                    'company_id'          => $company->id,
                    'department_id'       => $dept->id,
                    'job_title'           => $title,
                    'employment_type'     => $type,
                    'start_date'          => $start->toDateString(),
                    'end_date'            => $end?->toDateString(),
                    'finalized_at'        => $start->copy()->addDays(7),
                    'finalized_by'        => $hr->id,
                    'created_by'          => $hr->id,
                ];
                $row = $payload + [
                    'uuid'                => (string) Str::uuid(),
                    'responsibilities'    => $faker->paragraph(2),
                    'skills'              => json_encode($faker->randomElements($skillsBank, $faker->numberBetween(2, 6))),
                    'employment_status'   => $end ? 'ended' : 'active',
                    'supervisor_name'     => $faker->name(),
                    'location'            => $company->city,
                    'salary_currency'     => 'KES',
                    'salary_min'          => $faker->numberBetween(60_000, 200_000),
                    'salary_max'          => $faker->numberBetween(200_000, 600_000),
                    'status'              => $status,
                    'integrity_hash'      => hash('sha256', json_encode($payload) . $secret),
                    'created_at'          => $start->copy()->addDays(7),
                    'updated_at'          => $start->copy()->addDays(7),
                ];
                $rows[] = $row;
            }
        }

        // Chunked insert
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('work_experiences')->insert($chunk);
        }

        // Build terminations + status rows referencing newly inserted experiences
        $expIds = DB::table('work_experiences')
            ->where('status', 'terminated')
            ->pluck('id', 'uuid');

        foreach ($rows as $row) {
            if ($row['status'] !== 'terminated' || !isset($expIds[$row['uuid']])) continue;
            $expId = $expIds[$row['uuid']];

            $type = $faker->randomElement([
                'resignation', 'resignation', 'end_of_contract',
                'redundancy', 'mutual_agreement', 'dismissal_for_cause',
                'retirement',
            ]);
            $terminations[] = [
                'work_experience_id' => $expId,
                'termination_date'   => $row['end_date'],
                'termination_type'   => $type,
                'reason'             => $faker->sentence(8),
                'remarks'            => $faker->boolean(40) ? $faker->sentence() : null,
                'eligible_for_rehire' => $faker->boolean(70),
                'recorded_by'        => $row['created_by'],
                'recorded_at'        => $row['end_date'],
                'integrity_hash'     => hash('sha256', $expId . $row['end_date'] . $type),
                'created_at'         => $row['end_date'],
                'updated_at'         => $row['end_date'],
            ];
            $statusRows[] = [
                'work_experience_id' => $expId,
                'status'             => 'finalized',
                'changed_by'         => $row['created_by'],
                'reason'             => 'initial finalization',
                'occurred_at'        => $row['finalized_at'],
            ];
            $statusRows[] = [
                'work_experience_id' => $expId,
                'status'             => 'terminated',
                'changed_by'         => $row['created_by'],
                'reason'             => $type,
                'occurred_at'        => $row['end_date'],
            ];
        }

        foreach (array_chunk($terminations, 200) as $chunk) {
            DB::table('employment_terminations')->insert($chunk);
        }
        foreach (array_chunk($statusRows, 500) as $chunk) {
            DB::table('experience_statuses')->insert($chunk);
        }
    }

    private function seedFraudFlags($faker): void
    {
        $codes = [
            ['DUPLICATE_JOB',    'high',     'Overlapping employment recorded for the same employee.'],
            ['SELF_KIN_CREATE',  'medium',   'HR shares a last name with the employee.'],
            ['BURST_CREATE',     'medium',   'Burst experience creation in 24h.'],
            ['DATE_IMPLAUSIBLE', 'low',      'Suspicious start/end dates.'],
            ['NRB_MISMATCH',     'critical', 'NRB-recorded name does not match HR submission.'],
        ];

        $sample = WorkExperience::query()
            ->inRandomOrder()
            ->limit(120)
            ->get(['id', 'created_by']);

        $rows = [];
        foreach ($sample as $exp) {
            [$code, $severity, $desc] = $codes[array_rand($codes)];
            $status = $faker->randomElement(['open','open','open','investigating','dismissed','confirmed']);
            $rows[] = [
                'uuid'         => (string) Str::uuid(),
                'subject_type' => WorkExperience::class,
                'subject_id'   => $exp->id,
                'raised_by'    => null,
                'rule_code'    => $code,
                'severity'     => $severity,
                'status'       => $status,
                'description'  => $desc,
                'evidence'     => json_encode(['actor_id' => $exp->created_by]),
                'resolved_by'  => in_array($status, ['confirmed','dismissed']) ? $exp->created_by : null,
                'resolved_at'  => in_array($status, ['confirmed','dismissed']) ? now() : null,
                'resolution_notes' => null,
                'created_at'   => now(),
                'updated_at'   => now(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('fraud_flags')->insert($chunk);
        }
    }

    /**
     * Convenience aliases that map predictable email addresses to real
     * accounts so users don't have to remember `headhr+1@…` etc.
     */
    private function seedConvenienceAliases(string $hash, User $admin, $roles, array $companies, array $headHrs, array $hrs): void
    {
        // Park alias accounts at the LAST company so they don't displace
        // the seeded `headhr+N@` / `hr+N-M@` accounts at company #1.
        $aliasCompany = end($companies) ?: ($companies[0] ?? null);
        if (!$aliasCompany) return;

        // headhr@ alias — Head HR at the alias company (revokes the existing
        // seeded one at that company so we have a single active Head HR).
        if (true) {
            $alias = User::firstOrCreate(
                ['email' => 'headhr@hrassist.local'],
                [
                    'first_name' => 'Hera',  'last_name'  => 'Otieno',
                    'national_id' => '79000001',
                    'password'    => $hash,
                    'status'      => UserStatus::Active,
                    'email_verified_at' => now(),
                ]
            );
            DB::table('role_user')->insertOrIgnore([
                'role_id' => $roles[RoleSlug::HeadHr->value],
                'user_id' => $alias->id, 'company_id' => $aliasCompany->id,
                'assigned_at' => now(), 'assigned_by' => $admin->id,
            ]);
            // Revoke any other active Head HR at this company so there's only one.
            HeadHrProfile::where('company_id', $aliasCompany->id)
                ->where('user_id', '!=', $alias->id)
                ->where('status', 'active')
                ->update(['status' => 'revoked', 'revoked_at' => now()]);

            HeadHrProfile::firstOrCreate(
                ['user_id' => $alias->id, 'company_id' => $aliasCompany->id],
                ['appointed_by' => $admin->id, 'appointed_at' => now(), 'status' => 'active']
            );
        }

        // hr@ alias
        if (true) {
            $alias = User::firstOrCreate(
                ['email' => 'hr@hrassist.local'],
                [
                    'first_name' => 'Harvey', 'last_name' => 'Karanja',
                    'national_id' => '79000002',
                    'password'    => $hash,
                    'status'      => UserStatus::Active,
                    'email_verified_at' => now(),
                ]
            );
            DB::table('role_user')->insertOrIgnore([
                'role_id' => $roles[RoleSlug::Hr->value],
                'user_id' => $alias->id, 'company_id' => $aliasCompany->id,
                'assigned_at' => now(), 'assigned_by' => $admin->id,
            ]);
            HrProfile::firstOrCreate(
                ['user_id' => $alias->id, 'company_id' => $aliasCompany->id],
                ['job_title' => 'HR Officer', 'status' => 'active', 'appointed_at' => now()]
            );
        }

        // employee@ alias — also linked to a known NID (12345678) with a
        // verified canonical record so they immediately see history.
        $employee = \App\Models\Employee::firstOrCreate(
            ['national_id' => '12345678'],
            [
                'first_name'          => 'Asha', 'last_name' => 'Mwangi',
                'verification_status' => 'verified',
                'verified_at'         => now(),
            ]
        );
        $emp = User::firstOrCreate(
            ['email' => 'employee@hrassist.local'],
            [
                'first_name' => 'Asha', 'last_name' => 'Mwangi',
                'national_id' => '12345678',
                'national_id_status' => 'verified',
                'national_id_verified_at' => now(),
                'password'    => $hash,
                'status'      => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
        DB::table('role_user')->insertOrIgnore([
            'role_id' => $roles[RoleSlug::Employee->value],
            'user_id' => $emp->id, 'company_id' => null,
            'assigned_at' => now(), 'assigned_by' => $admin->id,
        ]);
        \App\Models\EmployeeProfile::firstOrCreate(
            ['employee_id' => $employee->id, 'user_id' => $emp->id],
            ['claimed_at' => now(), 'claim_status' => 'verified']
        );
    }
}
