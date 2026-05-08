<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkExperience;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<WorkExperience> */
class WorkExperienceFactory extends Factory
{
    protected $model = WorkExperience::class;

    public function definition(): array
    {
        $employee = Employee::factory()->create();
        $company  = Company::factory()->create();
        $creator  = User::factory()->create();

        return [
            'uuid'                => (string) Str::uuid(),
            'employee_id'         => $employee->id,
            'national_id'         => $employee->national_id,
            'full_name_snapshot'  => trim("{$employee->first_name} {$employee->last_name}"),
            'company_id'          => $company->id,
            'job_title'           => $this->faker->jobTitle(),
            'employment_type'     => 'full_time',
            'start_date'          => $this->faker->date('Y-m-d', '-3 years'),
            'end_date'            => null,
            'employment_status'   => 'active',
            'status'              => 'finalized',
            'finalized_at'        => now(),
            'finalized_by'        => $creator->id,
            'created_by'          => $creator->id,
        ];
    }
}
