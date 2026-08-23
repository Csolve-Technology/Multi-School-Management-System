<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Modules\RolePermission\Entities\Permission;

class UserRolePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $route = null)
    {
        if (!Auth::guard('web')->check()) {
            return redirect()->route('login');
        }

        $permissions = app('permission');
        $breakGlass = function_exists('activeBreakGlass') ? activeBreakGlass() : null;

        if (auth()->user()->role_id == 3 && Cache::get('have_due_fees_' . auth()->user()->id)) {
            $url = explode('/', $request->getRequestUri());
            $param = end($url);
            $students = Cache::get('have_due_fees_' . auth()->user()->id);

            if (in_array($param, $students) && !in_array(Route::currentRouteName(), ["parent_fees", "fees.student-fees-list-parent"])) {
                abort(403);
            } else {
                return $next($request);
            }
        }

        // Subscription packages must not block city break-glass read-only browsing.
        if (!$breakGlass && !$this->hasPermission($route)) {
            abort(403);
        }

        $candidates = array_values(array_filter([
            $route,
            optional($request->route())->getName(),
        ]));

        if (function_exists('isCityOfficerInCityMode') && isCityOfficerInCityMode()) {
            foreach ($candidates as $candidate) {
                if (function_exists('cityOfficerMayAccessRoute') && cityOfficerMayAccessRoute($candidate, $permissions ?: [])) {
                    return $next($request);
                }
            }
            abort(403);
        }

        if ($breakGlass) {
            $list = is_array($permissions) ? $permissions : [];
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $list, false)) {
                    return $next($request);
                }
                if (function_exists('userPermission') && $candidate && userPermission($candidate)) {
                    return $next($request);
                }
            }
            abort(403);
        }

        $roleId = Auth::user()->role_id;
        if ((!is_null($permissions)) && ((int) $roleId !== 1)) {
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $permissions, false)) {
                    return $next($request);
                }
            }
            abort(403);
        }

        return $next($request);
    }

    public function hasPermission($route)
    {
        $permissions = Permission::with(['subModule'])->get();
        $parent_module = $permissions->where('route', $route)->first();
        if (!$parent_module) {
            foreach ($permissions as $permission) {
                $children_module = $permission->subModule->where('route', $route)->first();
                if ($children_module) {
                    $parent_module = $permission;
                    break;
                }
            }
        }

        if ($parent_module) {
            $parent_module_id = $parent_module->id;
            $school_permissions = planPermissions('menus', true);
            $key = false;
            foreach ($school_permissions as $permission => $id) {
                if ($id == $parent_module_id) {
                    $key = $permission;
                    break;
                }
            }

            if ($key) {
                return isMenuAllowToShow($key);
            }
        }
        return true;
    }
}
