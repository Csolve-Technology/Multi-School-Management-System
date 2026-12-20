<?php

namespace App\View\Components;

use App\SmParent;
use Illuminate\View\Component;
use App\Traits\SidebarDataStore;
use Illuminate\Support\Facades\Cache;
use Modules\MenuManage\Entities\Sidebar;
use Modules\RolePermission\Entities\Permission;
use Modules\MenuManage\Entities\AlternativeModule;
use Modules\MenuManage\Entities\PermissionSection;
use Modules\RolePermission\Entities\AssignPermission;

class SidebarComponent extends Component
{
    use SidebarDataStore;
    public function __construct()
    {
        //
    }

    public function render()
    {
        $data = [];
        $roleId = function_exists('cityEffectiveRoleId') ? cityEffectiveRoleId() : auth()->user()->role_id;
        if (function_exists('isCityOfficerInCityMode') && isCityOfficerInCityMode()
            && function_exists('ensureCityOfficerAccess')) {
            ensureCityOfficerAccess();
        }
        $this->defaultSidebarStore($roleId);
        $this->modulePermissionSidebar($roleId);
        $this->ensureReportMenu(auth()->user(), $roleId);
        $this->deActiveForPgsql();
        $this->deActiveForSaas();
        session()->put('role_permission_user_type', '');

        $data['sidebar_menus'] = sidebar_menus($roleId);
        $data['city_mode'] = function_exists('isCityOfficerInCityMode') && isCityOfficerInCityMode();
        $data['show_city_sidebar'] = function_exists('shouldShowCitySidebar') && shouldShowCitySidebar();
        $data['has_city_sidebar'] = false;

        if ($data['city_mode']) {
            $data['sidebar_menus'] = $data['sidebar_menus']->filter(function ($menu) {
                return $this->isCitySidebarNode($menu);
            })->values();
            $data['has_city_sidebar'] = $data['sidebar_menus']->isNotEmpty();
        } elseif (!$data['show_city_sidebar']) {
            $data['sidebar_menus'] = $data['sidebar_menus']->filter(function ($menu) {
                return !$this->isCitySidebarNode($menu);
            })->values();
            $data['has_city_sidebar'] = false;
        } else {
            $data['has_city_sidebar'] = $data['sidebar_menus']->contains(function ($menu) {
                return $this->isCitySidebarNode($menu);
            });
        }

        $data['paid_modules'] = $this->allActivePaidModules();
        $data['childrens'] = SmParent::myChildrens();

        return view('components.sidebar-component', $data);
    }

    private function isCitySidebarNode($menu): bool
    {
        $route = optional($menu->permissionInfo)->route;
        if (function_exists('isCityRouteName') && isCityRouteName($route)) {
            return true;
        }
        if ($menu->subModule && $menu->subModule->contains(function ($child) {
            return $this->isCitySidebarNode($child);
        })) {
            return true;
        }
        return false;
    }
}
