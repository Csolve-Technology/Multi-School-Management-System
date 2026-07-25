<?php

namespace App\Models;

use App\SmSchool;
use App\User;
use Illuminate\Database\Eloquent\Model;

class SchoolDailyMetric extends Model
{
    protected $fillable = [
        'school_id',
        'metric_date',
        'students_total',
        'students_active',
        'staff_total',
        'attendance_present',
        'attendance_total',
        'fees_collected',
        'fees_due',
        'exams_pass_rate',
        'classes_total',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'fees_collected' => 'float',
        'fees_due' => 'float',
        'exams_pass_rate' => 'float',
    ];

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }

    public function attendanceRate(): ?float
    {
        if (!$this->attendance_total) {
            return null;
        }
        return round(($this->attendance_present / $this->attendance_total) * 100, 2);
    }
}
