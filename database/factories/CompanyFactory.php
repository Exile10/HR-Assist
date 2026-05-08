<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'uuid'                 => (string) Str::uuid(),
            'legal_name'           => $this->faker->company(),
            'registration_number'  => 'KE-' . $this->faker->unique()->numerify('########'),
            'industry'             => $this->faker->randomElement(['Tech', 'Finance', 'Health', 'Logistics']),
            'country'              => 'KE',
            'city'                 => 'Nairobi',
            'contact_email'        => $this->faker->unique()->companyEmail(),
            'status'               => 'active',
            'verified_at'          => now()->toDateString(),
        ];
    }
}
