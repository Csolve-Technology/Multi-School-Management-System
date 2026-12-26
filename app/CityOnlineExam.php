<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CityOnlineExam extends Model
{
    protected $table = 'city_online_exams';

    protected $guarded = ['id'];

    public function targets()
    {
        return $this->hasMany(CityOnlineExamTarget::class, 'city_online_exam_id', 'id');
    }
}
