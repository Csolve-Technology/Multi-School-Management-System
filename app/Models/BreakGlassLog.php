<?php

namespace App\Models;

use App\SmSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class BreakGlassLog extends Model
{
    protected $fillable = [
        'city_user_id',
        'school_id',
        'reason',
        'allow_write',
        'started_at',
        'ended_at',
        'expires_at',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'allow_write' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function cityUser()
    {
        return $this->belongsTo(User::class, 'city_user_id');
    }

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }

    public function actions()
    {
        return $this->hasMany(BreakGlassAction::class, 'break_glass_log_id');
    }

    public function allowsWrite(): bool
    {
        return (bool) $this->allow_write;
    }

    public function isActive(): bool
    {
        if ($this->ended_at) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }
}
