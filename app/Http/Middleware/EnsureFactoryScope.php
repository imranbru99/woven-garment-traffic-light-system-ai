<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFactoryScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->isSuperAdmin() && empty($user->factory_id)) {
            abort(403, 'User is not assigned to any factory.');
        }

        $requestedFactoryId = $request->header('X-Factory-Id') ?? $request->input('factory_id');
        if ($requestedFactoryId !== null && ! $user->canAccessFactory((int) $requestedFactoryId)) {
            abort(403, 'Cross-factory access is forbidden.');
        }

        return $next($request);
    }
}
