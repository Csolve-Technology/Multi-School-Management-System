<?php

namespace Modules\MenuManage\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\RolePermission\Entities\Permission;

class Sidebar extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function permissionInfo()
    {
        return $this->belongsTo(Permission::class, 'permission_id', 'id')->withDefault();
    }

    public function parentMenu()
    {
        return $this->belongsTo(Permission::class, 'parent', 'id')->withDefault();
    }

    public function deActiveChild()
    {
        $roleId = $this->sidebarRoleId();
        return $this->hasMany('Modules\MenuManage\Entities\Sidebar', 'parent', 'permission_id')
            ->orderBy('position', 'ASC')
            ->where('user_id', auth()->user()->id)->where('role_id', $roleId)->where('active_status', 0);
    }

    public function userChildMenu()
    {
        $roleId = $this->sidebarRoleId();
        return $this->hasMany('Modules\MenuManage\Entities\Sidebar', 'parent', 'permission_id')->when(is_role_based_sidebar(), function ($q) use ($roleId) {
            $q->where('user_id', auth()->user()->id)->where('role_id', $roleId);
        });
    }

    public function subModule()
    {
        $user = auth()->user();
        $roleId = $this->sidebarRoleId($user);
        $is_role_based_sidebar = is_role_based_sidebar();
        return $this->hasMany('Modules\MenuManage\Entities\Sidebar', 'parent', 'permission_id')

            // ->whereNotIn('permission_id', deActivePermissions())
            ->with(['permissionInfo' => function($q){
                $q->when(moduleStatusCheck('CustomMenu'), function($q){
                    $q->with('customMenu');
                });
            }, 'subModule'])

            ->when(!$is_role_based_sidebar, function($q) use($user, $roleId){
                $q->whereHas('permissionInfo', function ($q) use ($roleId) {
                    $q->where('menu_status', 1)->when($roleId == 2, function ($q) {
                        $q->where('is_student', 1);
                    })->when($roleId == 3, function ($q) {
                        $q->where('is_parent', 1);
                    })->when($roleId == 4, function ($q) {
                        $q->where('is_teacher', 1)->orWhere('is_admin', 1)->where('user_id',null);
                    })->when(!in_array($roleId, [2,3,4]), function ($q) {
                        $q->where('is_admin', 1);
                    });
                })->where('user_id', $user->id)->where('role_id', $roleId);
            }, function ($q){
                $q->orWhere(function ($q){
                    $q->whereNull('user_id')->orWhereNull('role_id');
                });
            })
            ->where('active_status', 1)->orderBy('position', 'ASC');
    }

    public function deActiveSubMenu()
    {
        $user = auth()->user();
        $roleId = $this->sidebarRoleId($user);
        return $this->hasMany('Modules\MenuManage\Entities\Sidebar', 'parent', 'permission_id')
            // ->whereNotIn('permission_id', deActivePermissions())
            ->with('permissionInfo', 'deActiveSubMenu')
            ->whereHas('permissionInfo', function ($q) use ($roleId) {
                $q->where('menu_status', 1)->when($roleId == 2, function ($q) {
                    $q->where('is_student', 1);
                })->when($roleId == 3, function ($q) {
                    $q->where('is_parent', 1);
                })->when(!in_array($roleId, [2, 3]), function ($q) {
                    $q->where('is_admin', 1);
                });
            })
            ->where('user_id', $user->id)->where('role_id', $roleId)->where('active_status', 0)->orderBy('position', 'ASC');
    }

    public function permissionSection()
    {
        return $this->belongsTo(PermissionSection::class, 'permission_id', 'id')->whereNotNull('parent_section')->withDefault();
    }

    public function scopeDeActiveMenuUser($q, $role_id = null)
    {
        return $q->where('ignore', 0)
            ->where('active_status', 0)
            ->when(!$role_id, function ($q) {
                $roleId = $this->sidebarRoleId();
                $q->where('user_id', auth()->user()->id)->where('role_id', $roleId);
            }, function ($q) use ($role_id) {
                $q->where('role_id', $role_id)->whereNull('user_id');
            });
    }

    public function scopeActiveMenuUser($q, $role_id = null)
    {
        return $q->where('ignore', 0)
            ->where('active_status', 1)
            ->when(!$role_id, function ($q) {
                $roleId = $this->sidebarRoleId();
                $q->where('user_id', auth()->user()->id)->where('role_id', $roleId);
            }, function ($q) use ($role_id) {
                $q->where('role_id', $role_id);
            });
    }

    private function sidebarRoleId($user = null): int
    {
        $user = $user ?: auth()->user();
        if (function_exists('cityEffectiveRoleId')) {
            return cityEffectiveRoleId($user);
        }
        return $user ? (int) $user->role_id : 0;
    }

}
