<?php

use App\Enums\RoleSlug;
use App\Models\Company;
use App\Models\HrProfile;
use App\Models\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => seedRolesAndPermissions());

function makeHr(Company $company, ?string $nationalId = null): User
{
    $user = User::factory()->create(['national_id' => $nationalId]);
    $role = Role::where('slug', RoleSlug::Hr->value)->firstOrFail();
    $user->roles()->attach($role->id, [
        'company_id' => $company->id, 'assigned_at' => now(),
    ]);
    HrProfile::create([
        'user_id'    => $user->id,
        'company_id' => $company->id,
        'job_title'  => 'HR Officer',
        'status'     => 'active',
        'appointed_at' => now(),
    ]);
    return $user;
}

it('creates a finalized experience with integrity hash', function () {
    $company = Company::factory()->create();
    $hr      = makeHr($company, '99999999');
    Sanctum::actingAs($hr, ['role:hr', 'experience.create']);

    $payload = [
        'national_id'     => '12345678',
        'first_name'      => 'Asha',
        'last_name'       => 'Mwangi',
        'job_title'       => 'Backend Engineer',
        'employment_type' => 'full_time',
        'start_date'      => '2023-03-01',
    ];

    $resp = $this->postJson("/api/v1/companies/{$company->uuid}/experiences", $payload)
        ->assertCreated()
        ->json();

    expect($resp['data']['status'])->toBe('finalized')
        ->and($resp['data']['integrity_hash'])->toBeString()->toHaveLength(64);
});

it('blocks HR from recording their own experience', function () {
    $company = Company::factory()->create();
    $hr      = makeHr($company, '12345678');
    Sanctum::actingAs($hr, ['role:hr', 'experience.create']);

    $this->postJson("/api/v1/companies/{$company->uuid}/experiences", [
        'national_id'     => '12345678',
        'first_name'      => 'Self',
        'last_name'       => 'Person',
        'job_title'       => 'CTO',
        'employment_type' => 'full_time',
        'start_date'      => '2024-01-01',
    ])->assertStatus(422)
      ->assertJsonPath('code', 'self_experience_forbidden');
});
