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
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Walk-through fixture: one user per role, plus realistic content
 * so each dashboard has something to show.
 *
 *   admin@hrassist.local      / Demo!Pass2026   (System Administrator)
 *   headhr@hrassist.local     / Demo!Pass2026   (Head HR @ Acme)
 *   hr@hrassist.local         / Demo!Pass2026   (Standard HR @ Acme)
 *   employee@hrassist.local   / Demo!Pass2026   (Employee, NID 12345678)
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'Demo!Pass2026';

    public function run(): void
    {
        // Make sure roles/permissions exist.
        $this->call([PermissionSeeder::class, RoleSeeder::class]);

        $admin    = $this->ensureSystemAdmin();
        $acme     = $this->ensureCompany('Acme Ltd', 'KE-DEMO-0001');
        $globex   = $this->ensureCompany('Globex Corp', 'KE-DEMO-0002');
        $department = Department::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Engineering'],
            ['code' => 'ENG', 'is_active' => true]
        );

        $headHr = $this->ensureUser('headhr@hrassist.local', 'Halima', 'Otieno', '70000001');
        $hr     = $this->ensureUser('hr@hrassist.local',     'Hassan', 'Karanja', '70000002');
        $emp    = $this->ensureUser('employee@hrassist.local','Asha',   'Mwangi', '12345678');

        // Role attachments
        $this->attachRole($headHr, RoleSlug::HeadHr, $acme->id, $admin);
        $this->attachRole($hr,     RoleSlug::Hr,     $acme->id, $admin);
        $this->attachRole($emp,    RoleSlug::Employee, null,    $admin);

        // HR profiles
        HeadHrProfile::firstOrCreate(
            ['user_id' => $headHr->id, 'company_id' => $acme->id],
            [
                'appointed_by' => $admin->id,
                'appointed_at' => now()->subMonths(6),
                'status'       => 'active',
            ]
        );
        HrProfile::firstOrCreate(
            ['user_id' => $hr->id, 'company_id' => $acme->id],
            [
                'department_id' => $department->id,
                'staff_number'  => 'HR-001',
                'job_title'     => 'HR Officer',
                'status'        => 'active',
                'appointed_by'  => $headHr->id,
                'appointed_at'  => now()->subMonths(3),
            ]
        );

        // Canonical employee record + claim it for the demo user
        $employeeRow = Employee::firstOrCreate(
            ['national_id' => '12345678'],
            [
                'first_name'           => 'Asha',
                'last_name'            => 'Mwangi',
                'date_of_birth'        => '1995-04-12',
                'gender'               => 'female',
                'verification_status'  => 'verified',
                'verified_at'          => now(),
            ]
        );
        EmployeeProfile::firstOrCreate(
            ['employee_id' => $employeeRow->id, 'user_id' => $emp->id],
            [
                'claim_status' => 'verified',
                'claimed_at'   => now()->subMonths(2),
            ]
        );

        // Sample work experiences recorded by the standard HR
        /** @var ExperienceService $svc */
        $svc = app(ExperienceService::class);

        $hr->refresh();   // make sure roles are loaded for permission checks
        $emp->refresh();

        $this->ensureExperience($svc, $acme,   $hr, [
            'national_id'      => '12345678',
            'first_name'       => 'Asha',
            'last_name'        => 'Mwangi',
            'job_title'        => 'Backend Engineer',
            'employment_type'  => 'full_time',
            'start_date'       => '2023-03-01',
            'responsibilities' => 'Built billing service; on-call rotation.',
            'skills'           => ['php', 'mysql', 'redis'],
            'supervisor_name'  => 'M. Kamau',
            'location'         => 'Nairobi',
        ]);

        // A second, terminated experience at a different company so
        // employee dashboard shows multi-company history.
        $hr2User = $this->ensureUser('hr-globex@hrassist.local', 'Grace', 'Auma', '70000003');
        $this->attachRole($hr2User, RoleSlug::Hr, $globex->id, $admin);
        HrProfile::firstOrCreate(
            ['user_id' => $hr2User->id, 'company_id' => $globex->id],
            [
                'job_title'    => 'HR Manager',
                'status'       => 'active',
                'appointed_at' => now()->subYear(),
            ]
        );
        $hr2User->refresh();

        $earlier = $this->ensureExperience($svc, $globex, $hr2User, [
            'national_id'      => '12345678',
            'first_name'       => 'Asha',
            'last_name'        => 'Mwangi',
            'job_title'        => 'Junior Developer',
            'employment_type'  => 'full_time',
            'start_date'       => '2021-01-04',
            'end_date'         => '2023-02-25',
            'responsibilities' => 'Internal tools, dashboard maintenance.',
            'skills'           => ['python', 'sql'],
            'supervisor_name'  => 'P. Wanjiku',
            'location'         => 'Nairobi',
        ]);
        if ($earlier && $earlier->status !== 'terminated') {
            $svc->terminate($earlier, $hr2User, [
                'termination_date'    => '2023-02-25',
                'termination_type'    => 'resignation',
                'reason'              => 'Joined a new role.',
                'eligible_for_rehire' => true,
            ]);
        }

        $this->command?->info('Demo data ready. Logins:');
        $this->command?->line('  admin@hrassist.local      / ' . self::PASSWORD);
        $this->command?->line('  headhr@hrassist.local     / ' . self::PASSWORD);
        $this->command?->line('  hr@hrassist.local         / ' . self::PASSWORD);
        $this->command?->line('  employee@hrassist.local   / ' . self::PASSWORD);
    }

    /* ------------------------------------------------------------------ */

    private function ensureSystemAdmin(): User
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@hrassist.local'],
            [
                'first_name'        => 'System',
                'last_name'         => 'Administrator',
                'password'          => self::PASSWORD,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        $this->attachRole($admin, RoleSlug::SystemAdmin, null, $admin);
        return $admin;
    }

    private function ensureUser(string $email, string $first, string $last, string $nid): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'first_name'        => $first,
                'last_name'         => $last,
                'national_id'       => $nid,
                'password'          => self::PASSWORD,
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
    }

    private function ensureCompany(string $name, string $reg): Company
    {
        return Company::updateOrCreate(
            ['registration_number' => $reg],
            [
                'uuid'          => (string) Str::uuid(),
                'legal_name'    => $name,
                'industry'      => 'Tech',
                'country'       => 'KE',
                'city'          => 'Nairobi',
                'contact_email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
                'status'        => 'active',
                'verified_at'   => now()->toDateString(),
            ]
        );
    }

    private function attachRole(User $user, RoleSlug $slug, ?int $companyId, User $assignedBy): void
    {
        $role = Role::where('slug', $slug->value)->firstOrFail();

        $exists = $user->roles()
            ->where('roles.id', $role->id)
            ->wherePivot('company_id', $companyId)
            ->exists();

        if (!$exists) {
            $user->roles()->attach($role->id, [
                'company_id'  => $companyId,
                'assigned_at' => now(),
                'assigned_by' => $assignedBy->id,
            ]);
        }
    }

    private function ensureExperience(ExperienceService $svc, Company $company, User $actor, array $data): ?\App\Models\WorkExperience
    {
        $existing = \App\Models\WorkExperience::query()
            ->where('company_id', $company->id)
            ->where('national_id', $data['national_id'])
            ->where('start_date', $data['start_date'])
            ->first();

        return $existing ?: $svc->create($company, $actor, $data);
    }
}
