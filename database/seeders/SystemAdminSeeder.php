<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SystemAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@hrassist.local'],
            [
                'first_name'        => 'System',
                'last_name'         => 'Administrator',
                'password'          => 'ChangeMe!2026', // hashed via cast
                'status'            => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        $role = Role::where('slug', RoleSlug::SystemAdmin->value)->firstOrFail();

        if (!$admin->roles()->where('roles.id', $role->id)->exists()) {
            $admin->roles()->attach($role->id, [
                'company_id'  => null,
                'assigned_at' => now(),
            ]);
        }
    }
}
