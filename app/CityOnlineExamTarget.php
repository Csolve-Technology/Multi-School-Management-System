<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CityOnlineExamTarget extends Model
{
    protected $table = 'city_online_exam_targets';

    protected $guarded = ['id'];

    public function cityExam()
    {
        return $this->belongsTo(CityOnlineExam::class, 'city_online_exam_id', 'id');
    }

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id', 'id');
    }

    public function schoolExam()
    {
        return $this->belongsTo(SmOnlineExam::class, 'online_exam_id', 'id');
    }

    public function sectionIdList(): array
    {
        $ids = json_decode((string) $this->section_ids, true);

        return is_array($ids) ? array_values(array_map('intval', $ids)) : [];
    }
}
