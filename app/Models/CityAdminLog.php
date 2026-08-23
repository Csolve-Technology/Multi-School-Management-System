<?php

namespace App\Models;

use App\SmSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class CityAdminLog extends Model
{
    protected $fillable = [
        'actor_user_id',
        'action',
        'school_id',
        'payload_summary',
        'ip',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }
}
