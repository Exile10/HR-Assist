<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class EnsureRole
{
    /**
     * Usage: ->middleware('role:system_admin')
     *        ->middleware('role:hr,head_hr')
     *
     * The matched company scope (if any) is taken from route param `{company}`.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            throw new UnauthorizedHttpException('Bearer', 'Authentication required.');
        }

        $companyId = $request->route('company') instanceof \App\Models\Company
            ? $request->route('company')->id
            : ($request->route('company_id') ?? null);

        if (!$user->hasAnyRole($roles, $companyId)) {
            throw new AccessDeniedHttpException(
                sprintf('Required role: %s', implode('|', $roles))
            );
        }

        return $next($request);
    }
}
