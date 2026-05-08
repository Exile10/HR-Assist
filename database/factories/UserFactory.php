<?php

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'uuid'              => (string) Str::uuid(),
            'first_name'        => $this->faker->firstName(),
            'last_name'         => $this->faker->lastName(),
            'email'             => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'phone'             => $this->faker->numerify('+2547########'),
            'national_id'       => (string) $this->faker->numberBetween(10_000_000, 39_999_999),
            'password'          => Hash::make('Password!1234'),
            'status'            => UserStatus::Active,
            'timezone'          => 'Africa/Nairobi',
            'locale'            => 'en',
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null, 'status' => UserStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => UserStatus::Suspended]);
    }
}
