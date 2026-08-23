<?php

namespace App\Models;

use App\SmSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolDailyMetric extends Model
{
    protected $fillable = [
        'school_id',
        'metric_date',
        'students_total',
        'students_active',
        'students_male',
        'students_female',
        'parents_total',
        'teachers_total',
        'staff_total',
        'attendance_present',
        'attendance_total',
        'attendance_7d_present',
        'attendance_7d_total',
        'fees_collected',
        'fees_due',
        'exams_pass_rate',
        'classes_total',
        'sections_total',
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

    public function attendance7dRate(): ?float
    {
        if (!$this->attendance_7d_total) {
            return null;
        }
        return round(($this->attendance_7d_present / $this->attendance_7d_total) * 100, 2);
    }

    public function studentTeacherRatio(): ?float
    {
        if (!$this->teachers_total) {
            return null;
        }
        return round($this->students_active / $this->teachers_total, 1);
    }

    public function attendanceBelowThreshold(float $threshold = 80.0): bool
    {
        $rate = $this->attendanceRate();
        return $rate !== null && $rate < $threshold;
    }
}
