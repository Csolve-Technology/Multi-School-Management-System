<?php

namespace App\Models;

use App\SmSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class BreakGlassAction extends Model
{
    protected $fillable = [
        'break_glass_log_id',
        'city_user_id',
        'school_id',
        'method',
        'path',
        'route_name',
        'ip',
    ];

    public function log()
    {
        return $this->belongsTo(BreakGlassLog::class, 'break_glass_log_id');
    }

    public function cityUser()
    {
        return $this->belongsTo(User::class, 'city_user_id');
    }

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }
}
