<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $rolePerms = [
            RoleSlug::SystemAdmin->value => ['*'], // wildcard – everything
            RoleSlug::HeadHr->value      => [
                'hr.view', 'hr.manage', 'hr.suspend', 'hr.promote',
                'experience.create', 'experience.terminate', 'experience.view',
                'experience.search', 'experience.finalize',
                'verification.request', 'verification.report', 'national_id.lookup',
                'reports.company',
            ],
            RoleSlug::Hr->value          => [
                'experience.create', 'experience.terminate', 'experience.view',
                'experience.search', 'verification.request', 'national_id.lookup',
            ],
            RoleSlug::Employee->value    => [
                'profile.self', 'experience.view.self', 'dispute.create',
            ],
        ];

        $allPermIds = Permission::query()->pluck('id', 'slug');

        foreach ($rolePerms as $slug => $perms) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name'        => RoleSlug::from($slug)->label(),
                    'is_system'   => true,
                    'description' => 'System-defined role',
                ]
            );

            $ids = $perms === ['*']
                ? $allPermIds->values()->all()
                : $allPermIds->only($perms)->values()->all();

            $role->permissions()->sync($ids);
        }
    }
}
