<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the applicant account pages. Sends a signed-out visitor to the applicant
 * login (not the Filament admin login), and marks every response as non-cacheable so
 * the browser's Back button can't re-open someone's application page after logout.
 */
class EnsureApplicantAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('applicant')->check()) {
            return redirect()->guest(route('applicant.login'));
        }

        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
