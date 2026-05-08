<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class EnsurePermission
{
    /**
     * Usage: ->middleware('perm:experience.create')
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (!$user) {
            throw new UnauthorizedHttpException('Bearer', 'Authentication required.');
        }

        $companyId = $request->route('company') instanceof \App\Models\Company
            ? $request->route('company')->id
            : ($request->route('company_id') ?? null);

        if (!$user->hasPermission($permission, $companyId)) {
            throw new AccessDeniedHttpException("Missing permission: {$permission}");
        }

        return $next($request);
    }
}
