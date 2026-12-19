<?php 
namespace App\Providers;

use App\SmParent;
use App\SmStudent;
use App\Models\Plugin;
use App\SmNotification;
use App\Models\StudentRecord;
use App\SmGeneralSettings;
use App\Models\CustomMixin;
use Spatie\Valuestore\Valuestore;
use App\Models\MaintenanceSetting;
use App\Observers\SmStudentObserver;
use App\Observers\StudentRecordObserver;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Modules\MenuManage\Entities\Sidebar;
use Modules\MenuManage\Entities\SidebarNew;
use Modules\RolePermission\Entities\InfixRole;
use Modules\RolePermission\Entities\Permission;
use Modules\RolePermission\Entities\InfixModuleInfo;
use Modules\RolePermission\Entities\AssignPermission;
use Modules\RolePermission\Entities\InfixPermissionAssign;

class AppServiceProvider extends ServiceProvider
{

    public function boot()
    {
        StudentRecord::observe(StudentRecordObserver::class);
        SmStudent::observe(SmStudentObserver::class);

        try{
            if (function_exists('ensureDefaultSettingAssets')) {
                ensureDefaultSettingAssets();
            }
            if (function_exists('ensureChatSettingsFile')) {
                ensureChatSettingsFile();
            }
            Paginator::useBootstrapFour();
            Builder::defaultStringLength(191);
    
            view()->composer('backEnd.partials.parents_sidebar', function ($view) {
                $data =[
                    'childrens' => SmParent::myChildrens(),
                ];
                $view->with($data);
       

            });


            view()->composer('backEnd.partials.menu', function ($view) {
                $notifications = DB::table('notifications')->where('notifiable_id', auth()->id())
                    ->where('read_at', null)
                    ->get();

                foreach ($notifications as $notification){
                    $notification->data = json_decode($notification->data);
                }

                $view->with(['notifications_for_chat' => $notifications]);
            });

            view()->composer(['backEnd.master', 'backEnd.partials.menu'], function ($view) {
                    $data =[
                        'notifications' => SmNotification::notifications(),
                    ];
                    $view->with($data);
            });


            view()->composer(['plugins.tawk_to'], function ($view) {
                $data =[
                    'agent' => new \Jenssegers\Agent\Agent(),
                    'tawk_setting' => Plugin::where('name','tawk')->where('school_id',app('school')->id)->first()
                ];
                $view->with($data);
            });

            view()->composer(['backEnd.partials.menu', 'layouts.pb-site', 'frontEnd.home.front_master'], function ($view) {
                $pluginCheck = Plugin::whereIn('name',['tawk', 'messenger'])->where('school_id',app('school')->id)->get();
                $tawk = $pluginCheck->where('name', 'tawk')->first();
                $messenger = $pluginCheck->where('name', 'messenger')->first();
                $data = [
                    'position' => $tawk ? $tawk->position : null,
                    'messenger_position' => $messenger ? $messenger->position : null,
                ];
                $view->with($data);
            });

            view()->composer(['plugins.messenger'], function ($view) {
                $data =[
                    'agent' => new \Jenssegers\Agent\Agent(),
                    'messenger_setting' => Plugin::where('name','messenger')->where('school_id',app('school')->id)->first()
                ];
                $view->with($data);
            });

            if(Storage::exists('.app_installed') && Storage::get('.app_installed')){
                config(['broadcasting.default' => saasEnv('chatting_method')]);
                config(['broadcasting.connections.pusher.key' => saasEnv('pusher_app_key')]);
                config(['broadcasting.connections.pusher.secret' => saasEnv('pusher_app_secret')]);
                config(['broadcasting.connections.pusher.app_id' => saasEnv('pusher_app_id')]);
                config(['broadcasting.connections.pusher.options.cluster' => saasEnv('pusher_app_cluster')]);
            }

        } catch(\Exception $e){
            return false;
        }
    }

    public function register()
    {
        $this->app->register(RepositoryServiceProvider::class);
        $this->app->singleton('dashboard_bg', function () {
            $schoolId = function_exists('resolveTenantSchoolId') ? resolveTenantSchoolId() : (app()->bound('school') ? app('school')->id : null);
            if (!$schoolId) {
                return null;
            }
            return DB::table('sm_background_settings')->where('school_id', $schoolId)->where([['is_default', 1], ['title', 'Dashboard Background']])->first();
        });

        $this->app->singleton('school_info', function () {
            if (function_exists('schoolConfig')) {
                return schoolConfig();
            }
            if (app()->bound('school')) {
                return SmGeneralSettings::where('school_id', app('school')->id)->first();
            }
            return false;
        });

        $this->app->singleton('school_menu_permissions', function () {
            $module_ids = getPlanPermissionMenuModuleId();
            return InfixModuleInfo::where('parent_id', 0)->with(['children' ])->whereIn('id', $module_ids)->get();
        });

        $this->app->singleton('permission', function () {
            if (!Auth::check()) {
                return null;
            }

            $roleId = (int) Auth::user()->role_id;
            $schoolId = resolveTenantSchoolId();

            // Audited break-glass: the city officer acts with the target school's
            // Admin (role 5) permission set, not Super admin.
            if (activeBreakGlass()) {
                $roleId = function_exists('cityBreakGlassRoleId') ? cityBreakGlassRoleId() : 5;
            }

            $infixRole = InfixRole::find($roleId);
            $permissionIds = AssignPermission::where('role_id', $roleId)
                ->when(!$infixRole || $infixRole->is_saas == 0, function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                })->pluck('permission_id')->toArray();

            // Break-glass against a tenant that never received role-5 assignments:
            // fall back to the template school's Admin set so menus stay readable.
            if (empty($permissionIds) && function_exists('activeBreakGlass') && activeBreakGlass()
                && function_exists('cityTemplateSchoolId')) {
                $template = cityTemplateSchoolId();
                if ($template && $template !== (int) $schoolId) {
                    $permissionIds = AssignPermission::where('role_id', $roleId)
                        ->where('school_id', $template)
                        ->pluck('permission_id')->toArray();
                }
            }

            // No assignments: city officers fail closed (city routes only). Other
            // roles keep the historical permissive null fallback.
            if (empty($permissionIds)) {
                if (function_exists('isCityOfficerInCityMode') && isCityOfficerInCityMode()) {
                    return function_exists('cityPermissionRoutes') ? cityPermissionRoutes() : [];
                }
                return null;
            }

            return Permission::whereIn('id', $permissionIds)->pluck('route')->toArray();
        });

        $this->app->singleton('saasSettings', function () {
            return \Modules\Saas\Entities\SaasSettings::where('saas_status', 0)->pluck('infix_module_id')->toArray();
        });


        $this->app->singleton('sidebar_news', function () {
            return  Sidebar::get();
        });




    }
}