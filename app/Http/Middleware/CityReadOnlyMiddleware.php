<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Brian2694\Toastr\Facades\Toastr;

/**
 * City officers are read-only unless an active break-glass session is open.
 * Blocks mutating HTTP methods on school operational routes.
 */
class CityReadOnlyMiddleware
{
    public function handle($request, Closure $next)
    {
        if (!Auth::check() || !isCityOfficer()) {
            return $next($request);
        }

        // Platform superadmin (role 1 + is_administrator) keeps full platform rights.
        $user = Auth::user();
        if ((int) $user->role_id === 1 && ($user->is_administrator ?? 'no') === 'yes') {
            return $next($request);
        }

        if (activeBreakGlass()) {
            return $next($request);
        }

        if ($request->isMethod('get') || $request->isMethod('head') || $request->isMethod('options')) {
            return $next($request);
        }

        // City office routes (including POST break-glass) are allowed
        if ($request->is('city') || $request->is('city/*')) {
            return $next($request);
        }

        Toastr::error('City Education Office access is read-only. Use audited break-glass to intervene.', 'Denied');
        return redirect()->back();
    }
}
