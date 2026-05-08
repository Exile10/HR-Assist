<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        $durationMs = (int) ((microtime(true) - $start) * 1000);

        // Lightweight, non-blocking write. Drop on error.
        try {
            /** @var User|null $user */
            $user = $request->user();
            DB::table('api_logs')->insert([
                'user_id'          => $user?->id,
                'method'           => $request->getMethod(),
                'path'             => substr((string) $request->getPathInfo(), 0, 512),
                'route_name'       => optional($request->route())->getName(),
                'status_code'      => $response->getStatusCode(),
                'duration_ms'      => $durationMs,
                'ip_address'       => $request->ip(),
                'user_agent'       => substr((string) $request->userAgent(), 0, 512),
                'request_headers'  => json_encode($this->safeHeaders($request)),
                'request_body'     => json_encode($this->safeBody($request)),
                'response_summary' => json_encode(['size' => strlen((string) $response->getContent())]),
                'occurred_at'      => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    private function safeHeaders(Request $request): array
    {
        $h = $request->headers->all();
        unset($h['authorization'], $h['cookie'], $h['x-csrf-token']);
        return $h;
    }

    private function safeBody(Request $request): array
    {
        $body = $request->all();
        foreach (['password', 'password_confirmation', 'token', 'code', 'recovery_code'] as $k) {
            if (isset($body[$k])) $body[$k] = '***';
        }
        return $body;
    }
}
