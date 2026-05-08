<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::DEFINITIONS as $group => $perms) {
            foreach ($perms as $slug => $name) {
                Permission::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'group' => $group]
                );
            }
        }
    }

    public const DEFINITIONS = [
        'companies' => [
            'companies.view'       => 'View companies',
            'companies.create'     => 'Create companies',
            'companies.update'     => 'Update companies',
            'companies.suspend'    => 'Suspend companies',
            'companies.activate'   => 'Activate companies',
            'companies.delete'     => 'Delete companies',
        ],
        'hr' => [
            'hr.view'              => 'View HR staff',
            'hr.manage'            => 'Manage HR staff',
            'hr.suspend'           => 'Suspend HR staff',
            'hr.promote'           => 'Promote HR staff',
            'head_hr.appoint'      => 'Appoint Head HR',
            'head_hr.revoke'       => 'Revoke Head HR',
        ],
        'experience' => [
            'experience.create'    => 'Create work experience',
            'experience.terminate' => 'Record termination',
            'experience.view'      => 'View experiences',
            'experience.search'    => 'Search experiences',
            'experience.finalize'  => 'Finalize experience',
        ],
        'verification' => [
            'verification.request' => 'Request verification',
            'verification.report'  => 'Generate verification report',
            'national_id.lookup'   => 'Lookup National ID',
        ],
        'audit' => [
            'audit.view'           => 'View audit log',
            'audit.export'         => 'Export audit evidence',
            'fraud.investigate'    => 'Investigate fraud cases',
            'fraud.resolve'        => 'Resolve fraud cases',
        ],
        'reports' => [
            'reports.company'      => 'Company reports',
            'reports.system'       => 'System-wide reports',
        ],
        'system' => [
            'system.config'        => 'Configure system',
            'system.users'         => 'Manage system users',
            'system.policies'      => 'Configure policies',
        ],
        'self' => [
            'profile.self'         => 'View/edit own profile',
            'experience.view.self' => 'View own experiences',
            'dispute.create'       => 'Submit disputes',
        ],
    ];
}
