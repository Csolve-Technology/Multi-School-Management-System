<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SmOnlineExamViolation extends Model
{
    protected $table = 'sm_online_exam_violations';

    protected $guarded = ['id'];

    public const EVENT_TAB_HIDDEN = 'tab_hidden';
    public const EVENT_FOCUS_LOST = 'focus_lost';
    public const EVENT_COPY = 'copy';
    public const EVENT_CUT = 'cut';
    public const EVENT_PASTE = 'paste';
    public const EVENT_CONTEXT_MENU = 'context_menu';
    public const EVENT_PAGE_LEAVE = 'page_leave';
    public const EVENT_HEARTBEAT_GAP = 'heartbeat_gap';

    public function onlineExam()
    {
        return $this->belongsTo(SmOnlineExam::class, 'online_exam_id', 'id');
    }

    public function student()
    {
        return $this->belongsTo(SmStudent::class, 'student_id', 'id');
    }

    public function takeExam()
    {
        return $this->belongsTo(SmStudentTakeOnlineExam::class, 'take_online_exam_id', 'id');
    }

    public function scopeForSchool($query, int $schoolId, ?int $academicId = null)
    {
        $query->where('school_id', $schoolId);
        if ($academicId) {
            $query->where(function ($inner) use ($academicId) {
                $inner->where('academic_id', $academicId)
                    ->orWhere('un_academic_id', $academicId);
            });
        }

        return $query;
    }
}
