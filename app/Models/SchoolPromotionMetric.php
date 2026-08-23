<?php

namespace App\Models;

use App\SmSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolPromotionMetric extends Model
{
    protected $fillable = [
        'school_id',
        'academic_id',
        'academic_year',
        'academic_title',
        'promoted_count',
        'failed_count',
        'promotion_rate',
        'by_class',
    ];

    protected $casts = [
        'promotion_rate' => 'float',
        'by_class' => 'array',
    ];

    public function school()
    {
        return $this->belongsTo(SmSchool::class, 'school_id');
    }

    public function hasData(): bool
    {
        return ((int) $this->promoted_count + (int) $this->failed_count) > 0;
    }
}
