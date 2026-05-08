<?php

namespace App\Console\Commands;

use App\Services\Audit\AuditService;
use Illuminate\Console\Command;

class VerifyAuditChain extends Command
{
    protected $signature   = 'audit:verify-chain';
    protected $description = 'Walk the audit_logs hash chain and report tampering.';

    public function handle(AuditService $audit): int
    {
        $bad = $audit->verifyChain();

        if ($bad === null) {
            $this->info('Audit chain intact.');
            return self::SUCCESS;
        }

        $this->error("Audit chain broken — first bad row id: {$bad}");
        report(new \RuntimeException("Audit chain broken at id {$bad}"));
        return self::FAILURE;
    }
}
