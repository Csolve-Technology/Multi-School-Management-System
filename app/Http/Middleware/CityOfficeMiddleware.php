<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Brian2694\Toastr\Facades\Toastr;

class CityOfficeMiddleware
{
    public function handle($request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect('login');
        }

        if (!isCityOfficer()) {
            Toastr::error('You are not authorized for City Education Office.', 'Failed');
            return redirect()->back();
        }

        // Expire break-glass if TTL passed
        $bg = activeBreakGlass();
        if (session('break_glass_log_id') && !$bg) {
            session()->forget(['break_glass_log_id', 'break_glass_school_id', 'isSchoolAdmin']);
        }

        return $next($request);
    }
}
