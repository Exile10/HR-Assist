<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'uuid'                => (string) Str::uuid(),
            'national_id'         => (string) $this->faker->unique()->numberBetween(10_000_000, 39_999_999),
            'first_name'          => $this->faker->firstName(),
            'last_name'           => $this->faker->lastName(),
            'date_of_birth'       => $this->faker->date('Y-m-d', '-25 years'),
            'gender'              => $this->faker->randomElement(['male', 'female']),
            'verification_status' => 'unverified',
        ];
    }
}
