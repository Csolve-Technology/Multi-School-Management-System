<?php

namespace App\Models;

use App\SmSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolExamMetric extends Model
{
    protected $fillable = [
        'school_id',
        'academic_id',
        'exam_type_id',
        'academic_year',
        'academic_title',
        'exam_type_title',
        'students_examined',
        'students_in_classes',
        'avg_gpa',
        'avg_marks_percent',
        'exams_pass_rate',
        'exams_fail_rate',
        'distinction_rate',
        'result_completeness',
    ];

    protected $casts = [
        'avg_gpa' => 'float',
        'avg_marks_percent' => 'float',
        'exams_pass_rate' => 'float',
        'exams_fail_rate' => 'float',
        'distinction_rate' => 'float',
        'result_completeness' => 'float',
    ];

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }

    public function hasResults(): bool
    {
        return (int) $this->students_examined > 0 && $this->avg_gpa !== null;
    }
}
