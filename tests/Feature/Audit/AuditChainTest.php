<?php

use App\Models\Company;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => seedRolesAndPermissions());

it('writes a chained audit row and verifies the chain', function () {
    /** @var AuditService $audit */
    $audit = app(AuditService::class);

    $admin = User::factory()->create();
    $co1   = Company::factory()->create();
    $co2   = Company::factory()->create();

    $audit->record('test.first',  $admin, $co1, null, $co1->toArray());
    $audit->record('test.second', $admin, $co2, null, $co2->toArray());
    $audit->record('test.third',  $admin, $co1, ['x' => 1], ['x' => 2]);

    expect($audit->verifyChain())->toBeNull();
});

it('detects tampering in the chain', function () {
    /** @var AuditService $audit */
    $audit = app(AuditService::class);

    $admin = User::factory()->create();
    $co    = Company::factory()->create();
    $audit->record('test.a', $admin, $co);
    $audit->record('test.b', $admin, $co);

    // tamper with the first row
    DB::table('audit_logs')->orderBy('id')->limit(1)->update(['action' => 'TAMPERED']);

    expect($audit->verifyChain())->not->toBeNull();
});
