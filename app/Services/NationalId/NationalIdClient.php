<?php

namespace App\Services\NationalId;

use App\Models\Employee;
use App\Models\NationalIdVerification;
use App\Models\User;
use App\Support\KenyanNationalId;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Verification provider for Kenyan National IDs.
 *
 * Backed by Korapay's identity API:
 *   POST /merchant/api/v1/identities/ke/national-id
 *   Body : { "id": "12345678", "first_name": "...", "last_name": "..." }
 *   Auth : Bearer SECRET_KEY
 *
 * Behaviour:
 *  - Caches positive responses for `nrb.cache_ttl` seconds (keyed by the NID
 *    + supplied names so a different name doesn't reuse a stale match).
 *  - Records every call into `national_id_verifications`.
 *  - On HTTP/network error, returns status='error' so callers can decide
 *    whether to proceed or wait for the queue to retry later.
 *  - Driver selection via config: `korapay`, `fake` (dev), `noop`.
 */
class NationalIdClient
{
    public function __construct(private readonly HttpFactory $http) {}

    /**
     * Look up a National ID. `firstName` and `lastName` are required by
     * Korapay's match API; we still let callers omit them and we'll do a
     * "lookup-only" record when missing (status=error).
     *
     * @return array{
     *   status: string,                  // success | mismatch | not_found | error | invalid_format
     *   employee: ?\App\Models\Employee,
     *   payload: ?array,
     *   message: ?string,
     * }
     */
    public function lookup(
        string  $nationalId,
        ?string $firstName = null,
        ?string $lastName  = null,
        ?User   $requester = null,
    ): array {
        $id = KenyanNationalId::normalize($nationalId);

        if (!KenyanNationalId::isValidFormat($id)) {
            return ['status' => 'invalid_format', 'employee' => null, 'payload' => null, 'message' => 'Bad format.'];
        }

        $driver = config('hr_assist.nrb.driver', 'korapay');

        return match ($driver) {
            'fake'    => $this->fakeLookup($id, $firstName, $lastName, $requester),
            'noop'    => $this->record($id, $requester, 'error', null, null,
                            ['message' => 'NRB driver disabled (noop).']) + ['employee' => null, 'payload' => null, 'message' => 'NRB disabled.'],
            'smileid' => $this->smileIdLookup($id, $firstName, $lastName, $requester),
            default   => $this->korapayLookup($id, $firstName, $lastName, $requester),
        };
    }

    /* ---------------- Smile ID Enhanced KYC ---------------- */

    private function smileIdLookup(string $id, ?string $firstName, ?string $lastName, ?User $requester): array
    {
        $cfg        = config('hr_assist.nrb');
        $partnerId  = $cfg['smileid']['partner_id']  ?? null;
        $apiKey     = $cfg['smileid']['api_key']     ?? null;
        $sandbox    = (string) ($cfg['smileid']['environment'] ?? '0') === '0';

        if (!$partnerId || !$apiKey) {
            $this->record($id, $requester, 'error', null, null,
                ['message' => 'Smile ID not configured.', 'driver' => 'smileid']);
            return ['status' => 'error', 'employee' => null, 'payload' => null,
                    'message' => 'Smile ID partner_id / api_key missing in env.'];
        }

        $base = $sandbox
            ? 'https://testapi.smileidentity.com/v1/'
            : 'https://api.smileidentity.com/v1/';

        // Smile signature: base64( hmac_sha256( ISO8601_timestamp + partner_id + "sid_request", api_key ) )
        $timestamp = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
        $signature = base64_encode(hash_hmac('sha256', $timestamp . $partnerId . 'sid_request', $apiKey, true));

        $body = array_filter([
            'language'           => 'php',
            'callback_url'       => $cfg['smileid']['callback'] ?? '',
            'partner_id'         => $partnerId,
            'partner_params'     => [
                'job_id'   => 'hra-' . bin2hex(random_bytes(6)),
                'user_id'  => 'hra-' . ($requester?->id ?? 'system'),
                'job_type' => 5, // ENHANCED_KYC
            ],
            'source_sdk'         => 'PHP',
            'source_sdk_version' => '4.0.3',
            'country'            => 'KE',
            'id_type'            => 'NATIONAL_ID',
            'id_number'          => $id,
            'first_name'         => $firstName,
            'last_name'          => $lastName,
            'signature'          => $signature,
            'timestamp'          => $timestamp,
        ], fn ($v) => $v !== null && $v !== '');

        $started = microtime(true);
        try {
            $resp = $this->http
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->asJson()
                ->post($base . 'id_verification', $body);

            $ms   = (int) ((microtime(true) - $started) * 1000);
            $data = $resp->json() ?? [];

            // Smile ID always returns HTTP 200; the verdict is in `ResultCode`.
            // 1012 = exact match, 1014 = partial match, 1013 = no match,
            // 1011 = ID validated (no field match), 0815 = ID not found.
            $code = (string) ($data['ResultCode'] ?? '');
            $text = (string) ($data['ResultText'] ?? '');

            $verdict = match ($code) {
                '1012'                  => 'success',
                '1014', '1011', '1013'  => 'mismatch',
                '0815', '1019'          => 'not_found',
                default                 => $resp->successful() ? 'mismatch' : 'error',
            };

            $extra = [
                'http_status' => $resp->status(),
                'response_ms' => $ms,
                'requested_first' => $firstName,
                'requested_last'  => $lastName,
                'result_code' => $code,
                'driver'      => 'smileid',
            ];

            if ($verdict === 'success') {
                // Map Smile ID payload onto our canonical Employee shape.
                $payload = [
                    'id'            => $id,
                    'first_name'    => $data['FirstName']  ?? $firstName,
                    'last_name'     => $data['LastName']   ?? $lastName,
                    'middle_name'   => $data['OtherNames'] ?? null,
                    'date_of_birth' => $this->parseSmileDob($data['DOB'] ?? null),
                    'gender'        => $data['Gender']     ?? null,
                ];
                Cache::put(sprintf('nrb:%s:%s:%s', $id, strtolower($firstName ?? ''), strtolower($lastName ?? '')),
                    $payload, $cfg['cache_ttl']);
                $employee = $this->upsertEmployee($id, $payload);
                $this->record($id, $requester, 'success', $employee?->id, $data, $extra);
                return ['status' => 'success', 'employee' => $employee, 'payload' => $payload, 'message' => $text ?: null];
            }

            $this->record($id, $requester, $verdict, null, $data, $extra);
            return ['status' => $verdict, 'employee' => null, 'payload' => $data,
                    'message' => $text ?: null];
        } catch (\Throwable $e) {
            Log::error('Smile ID exception', ['id' => $id, 'msg' => $e->getMessage()]);
            $this->record($id, $requester, 'error', null, null, [
                'response_ms' => (int) ((microtime(true) - $started) * 1000),
                'exception'   => $e->getMessage(),
                'driver'      => 'smileid',
            ]);
            return ['status' => 'error', 'employee' => null, 'payload' => null, 'message' => 'Network error contacting Smile ID.'];
        }
    }

    /** Smile ID returns DOB as 'dd/mm/yyyy' or 'yyyy-mm-dd' depending on country; normalise. */
    private function parseSmileDob(?string $raw): ?string
    {
        if (!$raw) return null;
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $raw);
            if ($dt) return $dt->format('Y-m-d');
        }
        return null;
    }

    /* ---------------------------------------------------------------- */

    private function korapayLookup(string $id, ?string $firstName, ?string $lastName, ?User $requester): array
    {
        $cfg = config('hr_assist.nrb');
        $key = config('hr_assist.nrb.korapay.secret_key');
        if (!$key) {
            Log::warning('Korapay secret key not configured.');
            $this->record($id, $requester, 'error', null, null, ['message' => 'NRB not configured.']);
            return ['status' => 'error', 'employee' => null, 'payload' => null, 'message' => 'NRB not configured.'];
        }

        $cacheKey = sprintf('nrb:%s:%s:%s', $id, strtolower($firstName ?? ''), strtolower($lastName ?? ''));
        if ($cached = Cache::get($cacheKey)) {
            $employee = $this->upsertEmployee($id, $cached);
            return ['status' => 'success', 'employee' => $employee, 'payload' => $cached, 'message' => null];
        }

        $started = microtime(true);
        try {
            // Korapay's contract:
            //   POST .../identities/ke/national-id
            //   { id, verification_consent (REQUIRED bool), validation: { first_name, last_name, ... } }
            $validation = array_filter([
                'first_name' => $firstName,
                'last_name'  => $lastName,
            ]);

            $payload = [
                'id'                   => $id,
                'verification_consent' => true,
            ];
            if (!empty($validation)) {
                $payload['validation'] = $validation;
            }

            $resp = $this->http
                ->timeout($cfg['timeout'])
                ->withToken($key)
                ->acceptJson()
                ->asJson()
                ->post(rtrim($cfg['korapay']['base_url'], '/') . $cfg['korapay']['endpoint'], $payload);

            $ms     = (int) ((microtime(true) - $started) * 1000);
            $body   = $resp->json();
            $okFlag = (bool) ($body['status'] ?? false);

            // Korapay returns HTTP 200 even for negative match results;
            // we read the boolean `status` field to distinguish.
            if (!$resp->successful()) {
                $this->record($id, $requester, 'error', null, $body, [
                    'http_status' => $resp->status(), 'response_ms' => $ms, 'requested_first' => $firstName, 'requested_last' => $lastName,
                ]);
                return ['status' => 'error', 'employee' => null, 'payload' => $body, 'message' => $body['message'] ?? 'Provider error.'];
            }

            if (!$okFlag) {
                // Negative top-level status: not found, bad input, or upstream error.
                $msg     = strtolower((string) ($body['message'] ?? ''));
                $verdict = match (true) {
                    str_contains($msg, 'not found') || str_contains($msg, 'no record') => 'not_found',
                    str_contains($msg, 'mismatch') || str_contains($msg, 'name') => 'mismatch',
                    default => 'error',
                };

                $this->record($id, $requester, $verdict, null, $body, [
                    'http_status' => $resp->status(), 'response_ms' => $ms,
                    'requested_first' => $firstName, 'requested_last' => $lastName,
                ]);
                return ['status' => $verdict, 'employee' => null, 'payload' => $body, 'message' => $body['message'] ?? null];
            }

            // Top-level status:true. Inspect data.validation.*.match — Korapay
            // can return success-with-mismatched-fields when names don't match.
            $payload     = $body['data'] ?? $body;
            $validations = $payload['validation'] ?? [];
            $mismatched  = [];
            foreach (['first_name', 'last_name', 'date_of_birth'] as $field) {
                if (isset($validations[$field]) && is_array($validations[$field])
                    && array_key_exists('match', $validations[$field])
                    && $validations[$field]['match'] === false) {
                    $mismatched[] = $field;
                }
            }

            if (!empty($mismatched)) {
                $this->record($id, $requester, 'mismatch', null, $body, [
                    'http_status' => $resp->status(), 'response_ms' => $ms,
                    'requested_first' => $firstName, 'requested_last' => $lastName,
                    'mismatched_fields' => $mismatched,
                ]);
                return [
                    'status'   => 'mismatch',
                    'employee' => null,
                    'payload'  => $payload,
                    'message'  => 'Name mismatch on: ' . implode(', ', $mismatched),
                ];
            }

            Cache::put($cacheKey, $payload, $cfg['cache_ttl']);
            $employee = $this->upsertEmployee($id, $payload);

            $this->record($id, $requester, 'success', $employee?->id, $body, [
                'http_status' => $resp->status(), 'response_ms' => $ms,
                'requested_first' => $firstName, 'requested_last' => $lastName,
            ]);

            return ['status' => 'success', 'employee' => $employee, 'payload' => $payload, 'message' => null];
        } catch (\Throwable $e) {
            Log::error('Korapay NRB exception', ['id' => $id, 'msg' => $e->getMessage()]);
            $this->record($id, $requester, 'error', null, null, [
                'response_ms' => (int) ((microtime(true) - $started) * 1000),
                'exception'   => $e->getMessage(),
            ]);
            return ['status' => 'error', 'employee' => null, 'payload' => null, 'message' => 'Network error contacting NRB.'];
        }
    }

    private function fakeLookup(string $id, ?string $firstName, ?string $lastName, ?User $requester): array
    {
        // Returns a deterministic synthetic match for dev; useful when you
        // don't want to hit Korapay's sandbox limits while seeding.
        $payload = [
            'id'            => $id,
            'first_name'    => $firstName ?: 'Asha',
            'last_name'     => $lastName  ?: 'Mwangi',
            'date_of_birth' => '1990-01-01',
            'gender'        => 'F',
        ];
        $employee = $this->upsertEmployee($id, $payload);
        $this->record($id, $requester, 'success', $employee?->id, $payload, ['driver' => 'fake']);
        return ['status' => 'success', 'employee' => $employee, 'payload' => $payload, 'message' => null];
    }

    private function upsertEmployee(string $id, array $payload): Employee
    {
        $employee = Employee::firstOrNew(['national_id' => $id]);
        $employee->fill([
            'first_name'          => $payload['first_name']  ?? $employee->first_name  ?? 'Unknown',
            'middle_name'         => $payload['middle_name'] ?? $payload['other_name'] ?? $employee->middle_name,
            'last_name'           => $payload['last_name']   ?? $employee->last_name   ?? 'Unknown',
            'date_of_birth'       => $payload['date_of_birth'] ?? $employee->date_of_birth,
            'gender'              => $this->normalizeGender($payload['gender'] ?? null) ?? $employee->gender,
            'verification_status' => config('hr_assist.nrb.auto_verify_employee') ? 'verified' : ($employee->verification_status ?? 'pending'),
            'verified_at'         => now(),
            'canonical_payload'   => $payload,
        ])->save();

        return $employee;
    }

    private function normalizeGender(?string $g): ?string
    {
        if (!$g) return null;
        $g = strtolower(trim($g));
        return match (true) {
            str_starts_with($g, 'm') => 'male',
            str_starts_with($g, 'f') => 'female',
            default => 'undisclosed',
        };
    }

    private function record(string $id, ?User $requester, string $status, ?int $employeeId, ?array $payload, array $extra = []): array
    {
        try {
            NationalIdVerification::create([
                'national_id'      => $id,
                'employee_id'      => $employeeId,
                'requested_by'     => $requester?->id,
                'status'           => $status,
                'request_payload'  => array_filter([
                    'requested_first' => $extra['requested_first'] ?? null,
                    'requested_last'  => $extra['requested_last']  ?? null,
                ]),
                'response_payload' => $payload,
                'provider'         => match (config('hr_assist.nrb.driver')) {
                    'fake'    => 'FAKE',
                    'smileid' => 'SMILEID',
                    'noop'    => 'NOOP',
                    default   => 'KORAPAY',
                },
                'http_status'      => $extra['http_status']  ?? null,
                'response_ms'      => $extra['response_ms']  ?? null,
                'verified_at'      => $status === 'success' ? now() : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record NRB attempt', ['err' => $e->getMessage()]);
        }
        return [];
    }
}
