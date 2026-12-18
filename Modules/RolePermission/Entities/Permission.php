<?php

namespace Modules\RolePermission\Entities;

use App\GlobalVariable;
use App\InfixModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Permission extends Model
{
    use HasFactory;

    protected $guarded = ['id'];    


    public function roles()
    {
        return $this->belongsToMany(InfixRole::class, 'assign_permissions', 'permission_id', 'role_id');
    }

    public function assign()
    {
        return $this->hasMany(AssignPermission::class, 'role_id', 'id');
    }


    public function customMenu()
    {
        // String relation avoids autoload fatal when CustomMenu module is not installed.
        return $this->belongsTo('Modules\CustomMenu\Entities\CustomMenu', 'custom_menu_id', 'id');
    }

    public function childs()
    {
        $studentParent = session()->get('role_permission_user_type');
        return $this->hasMany(Permission::class, 'parent_route', 'route')
        ->when(!in_array($studentParent, [2,3,GlobalVariable::isAlumni()]) , function($q){
            $q->where('is_admin', 1);
        })->when($studentParent == 2 || GlobalVariable::isAlumni(), function($q){
            $q->where('is_student', 1);
        }, function($elseQ){
            $elseQ->where('is_admin', 1);
        })->when($studentParent == 3, function($q){
            $q->where('is_parent', 1);
        }, function($elseQ){
            $elseQ->where('is_admin', 1);
        })
        ->with('childs');
    }

    public function parent()
    {
        return $this->belongsTo(Permission::class, 'parent_route', 'route');
    }

    public function subModule()
    {        
        $studentParent = (int) session()->get('role_permission_user_type');
        $role_id = auth()->user()->role_id;

        return $this->hasMany('Modules\RolePermission\Entities\Permission','parent_route','route')
        ->whereNotNull('route')->where('route', '!=', '')       
        ->when(($studentParent == 2), function($q){
            $q->where('is_student', 1);
        })->when($studentParent == 3, function($q){
            $q->where('is_parent', 1);
        })->when(!in_array($studentParent, [2,3,GlobalVariable::isAlumni()]) , function($q){
            $q->where('is_admin', 1)->orWhere('is_teacher', 1);
        })->when(moduleStatusCheck('CustomMenu'), function($q){
                    $q->with('customMenu');
                })

        // ->whereNotIn('id', deActivePermissions())
        ->where('menu_status', 1);
    }
    public function scopeWhereNotInDeaActiveModulePermission($query)
    {        
        $activeModuleList = InfixModuleManager::where('is_default', 0)
        ->whereNull('purchase_code')->pluck('name')->toArray();
          
        $deActiveModules = [];            
        foreach($activeModuleList as $module) {
            if(moduleStatusCheck($module)==false) {
                $deActiveModules[] = $module;
            }
        }
        return $query->where(function($q) use($deActiveModules) {
          $q->whereNotIn('module', $deActiveModules)->orWhereNull('module');           
        });
    }
    public static function boot()
    {
        parent::boot();
        $forgetPermissionCaches = function (array $keys) {
            try {
                $domain = function_exists('SaasDomain') ? SaasDomain() : 'app';
            } catch (\Throwable $e) {
                return;
            }
            foreach ($keys as $key) {
                Cache::forget($key . $domain);
            }
        };
        self::created(function ($model) use ($forgetPermissionCaches) {
            $forgetPermissionCaches(['PermissionList_', 'RoleList_', 'oldPermissionSync']);
        });
        self::updated(function ($model) use ($forgetPermissionCaches) {
            $forgetPermissionCaches([
                'PermissionList_',
                'RoleList_',
                'PolicyPermissionList_',
                'PolicyRoleList_',
                'oldPermissionSync',
            ]);
        });
    }
    public function scopeRoleWise($q)
    {
        $role_id = auth()->user()->role_id;
        return $q->whereNotNull('route')->where('route', '!=', '')       
        ->when(in_array($role_id, [2, GlobalVariable::isAlumni()]), function($q){
            $q->where('is_student', 1);
        })->when($role_id == 3, function($q){
            $q->where('is_parent', 1);
        })->when(!in_array($role_id, [2,3,GlobalVariable::isAlumni()]) , function($q){
            $q->where('is_admin', 1);
        });
    }
}
