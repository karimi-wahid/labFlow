<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->tenantContext->clear();

        $user = $request->user();

        if ($user === null || $user->isPlatformAdmin()) {
            return $next($request);
        }

        if ($user->tenant === null) {
            return $this->logOutUserWithoutTenant($request);
        }

        $this->tenantContext->setTenant($user->tenant);

        return $next($request);
    }

    /**
     * Log out a non-admin user who is not linked to a laboratory, so they are not stuck on error pages.
     */
    private function logOutUserWithoutTenant(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => __('Your account is not linked to a laboratory. Please contact support.'),
        ]);
    }
}
