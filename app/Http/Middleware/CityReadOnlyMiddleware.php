<?php

namespace App\Http\Middleware;

use App\Models\BreakGlassAction;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Brian2694\Toastr\Facades\Toastr;

/**
 * City officers are read-only unless an active break-glass session opted into write.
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

        // Logout and other auth/session actions are not school mutations.
        if ($this->isAuthSessionRoute($request)) {
            return $next($request);
        }

        if (function_exists('cityRedirectIfBreakGlassExpired')) {
            $expired = cityRedirectIfBreakGlassExpired($request);
            if ($expired) {
                return $expired;
            }
        }

        if ($request->isMethod('get') || $request->isMethod('head') || $request->isMethod('options')) {
            return $next($request);
        }

        // City office routes (including POST break-glass enter) are allowed
        if ($request->is('city') || $request->is('city/*')) {
            return $next($request);
        }

        $log = activeBreakGlass();
        if ($log && $log->allowsWrite()) {
            $this->logWriteAction($request, $log);
            return $next($request);
        }

        // Read-only break-glass: datatable/search POSTs are not mutations.
        if ($log && $this->isReadQueryPost($request)) {
            return $next($request);
        }

        if ($log) {
            Toastr::error('This break-glass session is read-only. Exit and re-enter with “Allow changes” to intervene.', 'Denied');
            return redirect()->back();
        }

        Toastr::error('City Education Office access is read-only. Use audited break-glass to intervene.', 'Denied');
        return redirect()->back();
    }

    private function logWriteAction($request, $log): void
    {
        $method = strtoupper($request->method());
        $path = substr((string) $request->path(), 0, 500);
        $routeName = optional($request->route())->getName();

        Log::info('city.break_glass.write', [
            'log_id' => $log->id,
            'city_user_id' => $log->city_user_id,
            'school_id' => $log->school_id,
            'method' => $method,
            'path' => $path,
            'route' => $routeName,
        ]);

        if (!Schema::hasTable('break_glass_actions')) {
            return;
        }

        try {
            BreakGlassAction::create([
                'break_glass_log_id' => $log->id,
                'city_user_id' => $log->city_user_id,
                'school_id' => $log->school_id,
                'method' => $method,
                'path' => $path,
                'route_name' => $routeName ? substr((string) $routeName, 0, 191) : null,
                'ip' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('city.break_glass.write_log_failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Datatable/search POSTs so read-only break-glass can still open lists.
     */
    private function isReadQueryPost($request): bool
    {
        if (!$request->isMethod('post')) {
            return false;
        }

        $name = strtolower((string) optional($request->route())->getName());
        $path = strtolower((string) $request->path());
        $haystack = $name . ' ' . $path;

        foreach (['delete', 'destroy', 'store', 'update', 'save', 'create', 'remove', 'assign', 'approve'] as $mutating) {
            if (strpos($haystack, $mutating) !== false) {
                return false;
            }
        }

        foreach (['datatable', 'search', 'ajax', 'select', 'dropdown'] as $read) {
            if (strpos($haystack, $read) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Auth/session routes must work for city officers (logout, student logout).
     */
    private function isAuthSessionRoute($request): bool
    {
        $name = optional($request->route())->getName();
        if (in_array($name, ['logout', 'student-logout'], true)) {
            return true;
        }

        return $request->is('logout', 'student-logout');
    }
}
