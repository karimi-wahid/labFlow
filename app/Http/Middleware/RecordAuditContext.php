<?php

namespace App\Http\Middleware;

use App\Support\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class RecordAuditContext
{
    /**
     * Remember the client IP so audit entries, including those written by
     * jobs this request dispatches, record where the action came from.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Context::addHidden(AuditLogger::CONTEXT_IP_KEY, $request->ip());

        return $next($request);
    }
}
