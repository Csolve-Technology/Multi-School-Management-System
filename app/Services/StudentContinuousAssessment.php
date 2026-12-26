<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\SmExamSetup;
use App\SmExamType;
use App\SmMarkStore;
use App\SmSubject;
use Illuminate\Support\Facades\Auth;

class StudentContinuousAssessment
{
    public function forStudent($student): array
    {
        if (!$student || moduleStatusCheck('University')) {
            return [];
        }

        $schoolId = (int) ($student->school_id ?: (Auth::check() ? Auth::user()->school_id : 0));
        $records = StudentRecord::with(['class:id,class_name', 'section:id,section_name'])
            ->where('student_id', $student->id)
            ->where('school_id', $schoolId)
            ->where('is_promote', 0)
            ->where('active_status', 1)
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $recordIds = $records->pluck('id');
        $marks = SmMarkStore::where('school_id', $schoolId)
            ->whereIn('student_record_id', $recordIds)
            ->get();

        if ($marks->isEmpty()) {
            return [];
        }

        $setups = SmExamSetup::where('school_id', $schoolId)
            ->whereIn('id', $marks->pluck('exam_setup_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $subjects = SmSubject::where('school_id', $schoolId)
            ->whereIn('id', $marks->pluck('subject_id')->filter()->unique())
            ->get(['id', 'subject_name'])
            ->keyBy('id');

        $terms = SmExamType::where('school_id', $schoolId)
            ->whereIn('id', $marks->pluck('exam_term_id')->filter()->unique())
            ->get(['id', 'title'])
            ->keyBy('id');

        $recordsById = $records->keyBy('id');
        $grouped = [];

        foreach ($marks as $mark) {
            $setup = $setups->get($mark->exam_setup_id);
            $record = $recordsById->get($mark->student_record_id);
            if (!$setup || !$record) {
                continue;
            }
            if ((int) $setup->section_id !== (int) $record->section_id || (int) $setup->class_id !== (int) $record->class_id) {
                continue;
            }

            $termId = (int) $mark->exam_term_id;
            $subjectId = (int) $mark->subject_id;
            $grouped[$record->id][$termId][$subjectId]['record'] = $record;
            $grouped[$record->id][$termId][$subjectId]['term'] = optional($terms->get($termId))->title;
            $grouped[$record->id][$termId][$subjectId]['subject'] = optional($subjects->get($subjectId))->subject_name;
            $grouped[$record->id][$termId][$subjectId]['absent'] = (int) $mark->is_absent === 1;
            $grouped[$record->id][$termId][$subjectId]['remarks'] = $mark->teacher_remarks;
            $grouped[$record->id][$termId][$subjectId]['parts'][] = [
                'title' => $setup->exam_title,
                'mark' => $mark->total_marks,
                'full' => $setup->exam_mark,
                'order' => $setup->id,
            ];
        }

        $pages = [];
        foreach ($grouped as $recordId => $termsGroup) {
            foreach ($termsGroup as $termId => $subjectsGroup) {
                $subjectCards = [];
                foreach ($subjectsGroup as $subject) {
                    usort($subject['parts'], function ($left, $right) {
                        return $left['order'] <=> $right['order'];
                    });
                    $obtained = 0;
                    $full = 0;
                    foreach ($subject['parts'] as $part) {
                        $obtained += (float) $part['mark'];
                        $full += (float) ($part['full'] ?? 0);
                    }
                    $subject['obtained'] = $obtained;
                    $subject['full'] = $full;
                    $subjectCards[] = $subject;
                }
                usort($subjectCards, function ($left, $right) {
                    return strcasecmp((string) $left['subject'], (string) $right['subject']);
                });
                $pages[] = [
                    'record' => $recordsById->get($recordId),
                    'term' => $subjectCards[0]['term'] ?? '',
                    'subjects' => $subjectCards,
                ];
            }
        }

        return $pages;
    }
}
