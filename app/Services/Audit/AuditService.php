<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tamper-evident audit log writer. Each row stores
 *
 *     current_hash = sha256( previous_hash || canonical_json(payload) || secret )
 *
 * The previous_hash is read inside a SELECT … FOR UPDATE so concurrent
 * writers never race the chain.
 */
class AuditService
{
    public function __construct(
        private readonly string $secret,
    ) {}

    public static function default(): self
    {
        return new self((string) config('hr_assist.audit.hash_secret'));
    }

    public function record(
        string $action,
        ?User  $actor,
        ?Model $subject = null,
        ?array $before  = null,
        ?array $after   = null,
        ?array $properties = null,
    ): AuditLog {
        return DB::transaction(function () use ($action, $actor, $subject, $before, $after, $properties) {
            $previousHash = DB::table('audit_logs')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('current_hash');

            $payload = [
                'action'        => $action,
                'actor_user_id' => $actor?->id,
                'actor_role'    => $actor?->roles->first()?->slug,
                'subject_type'  => $subject ? $subject::class : null,
                'subject_id'    => $subject?->getKey(),
                'before'        => $this->sanitize($before),
                'after'         => $this->sanitize($after),
                'properties'    => $properties,
                'occurred_at'   => now()->toIso8601String(),
            ];

            $current = hash('sha256', ($previousHash ?? '') . $this->canonical($payload) . $this->secret);

            $request = request();

            return AuditLog::create([
                'actor_user_id'      => $actor?->id,
                'actor_role'         => $payload['actor_role'],
                'action'             => $action,
                'subject_type'       => $payload['subject_type'],
                'subject_id'         => $payload['subject_id'],
                'before'             => $payload['before'],
                'after'              => $payload['after'],
                'ip_address'         => $request?->ip(),
                'user_agent'         => substr((string) $request?->userAgent(), 0, 512),
                'device_fingerprint' => $request?->header('X-Device-Fingerprint'),
                'previous_hash'      => $previousHash,
                'current_hash'       => $current,
                'occurred_at'        => now(),
            ]);
        });
    }

    /** Walk the chain end-to-end, returning the first row whose hash doesn't match. */
    public function verifyChain(): ?int
    {
        $previousHash = null;

        return DB::table('audit_logs')->orderBy('id')->cursor()
            ->reduce(function (?int $bad, $row) use (&$previousHash) {
                if ($bad !== null) return $bad;

                $payload = [
                    'action'        => $row->action,
                    'actor_user_id' => $row->actor_user_id,
                    'actor_role'    => $row->actor_role,
                    'subject_type'  => $row->subject_type,
                    'subject_id'    => $row->subject_id,
                    'before'        => $row->before  ? json_decode($row->before, true)  : null,
                    'after'         => $row->after   ? json_decode($row->after, true)   : null,
                    'properties'    => null,
                    'occurred_at'   => optional(\Carbon\Carbon::parse($row->occurred_at))->toIso8601String(),
                ];

                $expected = hash('sha256', ($previousHash ?? '') . $this->canonical($payload) . $this->secret);
                if (!hash_equals($expected, $row->current_hash)) {
                    return (int) $row->id;
                }
                $previousHash = $row->current_hash;
                return null;
            }, null);
    }

    /** Strip volatile/secret fields. */
    private function sanitize(?array $row): ?array
    {
        if (!$row) return $row;
        foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $k) {
            unset($row[$k]);
        }
        return $row;
    }

    private function canonical(array $payload): string
    {
        // recursive ksort for canonical JSON
        $sort = function (&$arr) use (&$sort) {
            if (!is_array($arr)) return;
            ksort($arr);
            foreach ($arr as &$v) $sort($v);
        };
        $sort($payload);
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
