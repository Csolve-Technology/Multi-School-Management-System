<?php
namespace App\Scopes;

use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Builder;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $table = $model->getTable();
        if (!Auth::check()) {
            return;
        }

        $breakGlassSchoolId = function_exists('cityBreakGlassSchoolId') ? cityBreakGlassSchoolId() : null;
        if ($breakGlassSchoolId) {
            $builder->where($table . '.school_id', $breakGlassSchoolId);
            return;
        }

        // Honour an explicit school_id filter only when the user may act as
        // that tenant. City officers can view aggregated metrics without
        // break-glass, but ?school_id= must not leak operational rows.
        if (request('school_id') && function_exists('cityCanActAsSchool') && cityCanActAsSchool(request('school_id'))) {
            $builder->where($table . '.school_id', (int) request('school_id'));
            return;
        }

        // Platform SaaS superadmin (not acting as a school admin) can see all tenants.
        if (moduleStatusCheck('Saas') == true
            && auth()->user()->is_administrator == 'yes'
            && Session::get('isSchoolAdmin') == false
            && auth()->user()->role_id == 1) {
            return;
        }

        $schoolId = function_exists('resolveTenantSchoolId')
            ? resolveTenantSchoolId()
            : (int) auth()->user()->school_id;

        $builder->where($table . '.school_id', $schoolId);
    }
}
