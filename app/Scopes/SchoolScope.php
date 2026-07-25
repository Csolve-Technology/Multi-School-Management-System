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
        $table=$model->getTable();
        if (Auth::check()) {
            // Audited city break-glass: force tenant to the elevated school
            if (Session::has('break_glass_school_id') && Session::get('break_glass_log_id')) {
                $builder->where($table.'.school_id', (int) Session::get('break_glass_school_id'));
                return;
            }
            // Honour an explicit school_id filter only for users entitled to that tenant,
            // otherwise a plain ?school_id= query string would read across schools.
            if (request('school_id') && cityCanViewSchool(request('school_id'))) {
                $builder->where($table.'.school_id', (int) request('school_id'));
            }
            elseif (app()->bound('school')) {
                if (moduleStatusCheck('Saas') == true && auth()->user()->is_administrator == "yes" && Session::get('isSchoolAdmin') == false && auth()->user()->role_id == 1) {
                    //
                } else {
                    $builder->where($table.'.school_id', app('school')->id);
                }
            } else {
                if (moduleStatusCheck('Saas') == true && auth()->user()->is_administrator == "yes" && Session::get('isSchoolAdmin') == false && auth()->user()->role_id == 1) {
                   //
                } else {
                    $builder->where($table.'.school_id', auth()->user()->school_id);
                }
            }
        }
    }
}
