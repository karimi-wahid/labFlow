<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $resolved = Permission::tryFrom($permission)
            ?? throw new InvalidArgumentException(sprintf('Unknown permission [%s].', $permission));

        $user = $request->user();

        if ($user === null || ! $user->hasPermission($resolved)) {
            abort(403);
        }

        return $next($request);
    }
}
