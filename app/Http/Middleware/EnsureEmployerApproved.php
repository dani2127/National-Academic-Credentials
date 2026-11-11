<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Employer pages are for organisations the Ministry has approved. An employer whose
 * organisation is missing, waiting or rejected is sent to Employer → Organisation instead
 * (accounts from before this check, or admin-created ones, land there on first sign-in).
 */
class EnsureEmployerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('employer') && !$user->isApprovedEmployer()) {
            return redirect()->route('employer.organisation');
        }

        return $next($request);
    }
}
