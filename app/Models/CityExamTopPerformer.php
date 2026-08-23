<?php

namespace App\Models;

use App\SmSchool;
use Illuminate\Database\Eloquent\Model;

class CityExamTopPerformer extends Model
{
    protected $fillable = [
        'school_id',
        'academic_id',
        'exam_type_id',
        'class_id',
        'section_id',
        'class_name',
        'section_name',
        'student_id',
        'student_name',
        'admission_no',
        'position',
        'gpa',
        'total_mark',
    ];

    protected $casts = [
        'gpa' => 'float',
        'total_mark' => 'float',
    ];

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }
}
