<?php

namespace App\Http\Middleware;

use App\SmCustomLink;
use App\SmFrontendPersmission;
use App\SmGeneralSettings;
use App\SmHeaderMenuManager;
use App\SmSocialMediaIcon;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Spatie\Valuestore\Valuestore;

class SubdomainMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (function_exists('ensureDefaultSettingAssets')) {
            ensureDefaultSettingAssets();
        }
        if (function_exists('ensureChatSettingsFile')) {
            ensureChatSettingsFile();
        }

        // City break-glass: bind elevated school only while the audit row is still active.
        // Also rewrite the in-memory Auth user school_id so every Auth::user()->school_id
        // write/read path (admission, staff, dashboard) targets the elevated tenant —
        // without mutating the city officer's row in the database.
        $breakGlass = function_exists('activeBreakGlass') ? activeBreakGlass() : null;
        if ($breakGlass) {
            $elevated = \App\SmSchool::find((int) $breakGlass->school_id);
            if ($elevated) {
                Session::put('domain', $elevated->domain);
                app()->forgetInstance('school');
                app()->instance('school', $elevated);
                if (Auth::check() && (int) Auth::user()->school_id !== (int) $elevated->id) {
                    Auth::user()->school_id = (int) $elevated->id;
                    Auth::user()->setRelation('school', $elevated);
                }
                if (function_exists('refreshTenantBranding')) {
                    refreshTenantBranding((int) $elevated->id);
                }
                return $next($request);
            }
        }

        $school = SaasSchool();
        // dd($school);
        Session::put('domain', $school->domain);
        app()->forgetInstance('school');
        app()->instance('school', $school);
        // Shared-host login: keep Auth and the bound tenant identical so scopes
        // and Auth::user()->school_id never diverge mid-request.
        if (Auth::check() && (int) Auth::user()->school_id !== (int) $school->id
            && function_exists('cityCanActAsSchool') && cityCanActAsSchool($school->id)) {
            Auth::user()->school_id = (int) $school->id;
            Auth::user()->setRelation('school', $school);
        } elseif (Auth::check() && (int) Auth::user()->school_id !== (int) $school->id) {
            $authSchool = Auth::user()->school;
            if ($authSchool) {
                Session::put('domain', $authSchool->domain);
                app()->forgetInstance('school');
                app()->instance('school', $authSchool);
                $school = $authSchool;
            }
        }
        $chat_settings = function_exists('ensureChatSettingsFile')
            ? ensureChatSettingsFile($school->domain)
            : storage_path('app/chat/' . Str::lower(str_replace(' ', '_', $school->domain)) . '_settings.json');

        app()->scoped('general_settings', function () use ($chat_settings) {
            return Valuestore::make($chat_settings);
        });

        view()->composer('frontEnd.home.front_master', function ($view) use ($school) {

            if(activeTheme() && activeTheme() == 'edulia'){
                $menus = SmHeaderMenuManager::when(activeTheme(), function($q){ $q->where('theme', activeTheme());})->when(activeTheme() == NULL, function($q){ $q->where('theme', 'default');})->whereNull('parent_id')->where('school_id', app('school')->id)->orderBy('position')->get();
            }else{
                $menus = SmHeaderMenuManager::where('theme', 'default')->whereNull('parent_id')->where('school_id', app('school')->id)->orderBy('position')->get();
            }

            $data = [
                'social_permission' => SmFrontendPersmission::where('name', 'Social Icons')->where('parent_id', 1)->where('is_published', 1)->where('school_id', app('school')->id)->first(),
                'menus' => $menus,
                'custom_link' => SmCustomLink::where('school_id', app('school')->id)->first(),
                'social_icons' => SmSocialMediaIcon::where('school_id', app('school')->id)->where('status', 1)->get(),
                'school' => $school,
            ];

            $view->with($data);

        });

        return $next($request);
    }
}
