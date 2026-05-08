<?php

use App\Enums\RoleSlug;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;

beforeEach(fn () => seedRolesAndPermissions());

it('grants role and permission checks correctly', function () {
    $user = User::factory()->create();
    $role = Role::where('slug', RoleSlug::Hr->value)->firstOrFail();
    $company = Company::factory()->create();

    $user->roles()->attach($role->id, ['company_id' => $company->id, 'assigned_at' => now()]);

    expect($user->hasRole(RoleSlug::Hr, $company->id))->toBeTrue()
        ->and($user->hasRole(RoleSlug::Hr, 99999))->toBeFalse()
        ->and($user->hasPermission('experience.create', $company->id))->toBeTrue()
        ->and($user->hasPermission('audit.view', $company->id))->toBeFalse();
});

it('system admin gate-passes everything', function () {
    $admin = User::factory()->create();
    $role  = Role::where('slug', RoleSlug::SystemAdmin->value)->firstOrFail();
    $admin->roles()->attach($role->id, ['assigned_at' => now()]);

    expect($admin->isSystemAdmin())->toBeTrue();
});

it('global roles satisfy company-scoped checks', function () {
    $admin = User::factory()->create();
    $company = Company::factory()->create();
    $role  = Role::where('slug', RoleSlug::SystemAdmin->value)->firstOrFail();
    $admin->roles()->attach($role->id, ['assigned_at' => now()]); // company_id = null

    expect($admin->hasRole(RoleSlug::SystemAdmin, $company->id))->toBeTrue();
});
