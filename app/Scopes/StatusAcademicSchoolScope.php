<?php

namespace App\Scopes;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Builder;

class StatusAcademicSchoolScope implements Scope
{

    public function apply(Builder $builder, Model $model)
    {
        $table = $model->getTable();
        $academicId = '.academic_id';
        if (moduleStatusCheck('University')) {
            $columns = Schema::getColumnListing($table);
            if (in_array('un_academic_id', $columns)) {
                $academicId = '.un_academic_id';
            }
        }

        if (!Auth::check()) {
            $builder->where($table . '.active_status', 1);
            return;
        }

        $breakGlassSchoolId = function_exists('cityBreakGlassSchoolId') ? cityBreakGlassSchoolId() : null;
        if ($breakGlassSchoolId) {
            $builder->where($table . '.active_status', 1)
                ->where($table . $academicId, getAcademicId())
                ->where($table . '.school_id', $breakGlassSchoolId);
            return;
        }

        if (moduleStatusCheck('Saas') == true
            && Auth::user()->is_administrator == 'yes'
            && Session::get('isSchoolAdmin') == false
            && Auth::user()->role_id == 1) {
            $builder->where($table . '.active_status', 1)->where($table . $academicId, getAcademicId());
            return;
        }

        $schoolId = function_exists('resolveTenantSchoolId')
            ? resolveTenantSchoolId()
            : (int) Auth::user()->school_id;

        $builder->where($table . '.active_status', 1)
            ->where($table . $academicId, getAcademicId())
            ->where($table . '.school_id', $schoolId);
    }
}
