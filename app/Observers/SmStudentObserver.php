<?php

namespace App\Observers;

use App\Models\StudentRecord;
use App\Services\StudentRollNumberService;
use App\SmStudent;

class SmStudentObserver
{
    public function updated(SmStudent $student): void
    {
        if (StudentRollNumberService::isRenumbering()) {
            return;
        }

        $nameFields = ['first_name', 'middle_name', 'last_name', 'full_name', 'active_status'];
        if (!$student->wasChanged($nameFields)) {
            return;
        }

        $keys = StudentRecord::query()
            ->where('student_id', $student->id)
            ->where('active_status', 1)
            ->get(['school_id', 'academic_id', 'class_id', 'section_id'])
            ->map(fn (StudentRecord $record) => StudentRollNumberService::sectionKeyFromRecord($record))
            ->filter()
            ->all();

        StudentRollNumberService::renumberSections($keys);
    }

    public function deleted(SmStudent $student): void
    {
        if (StudentRollNumberService::isRenumbering()) {
            return;
        }

        // Records may cascade or remain; renumber from any still-linked or original placement.
        $keys = StudentRecord::query()
            ->where('student_id', $student->id)
            ->get(['school_id', 'academic_id', 'class_id', 'section_id'])
            ->map(fn (StudentRecord $record) => StudentRollNumberService::sectionKeyFromRecord($record))
            ->filter()
            ->all();

        if (empty($keys) && $student->school_id && $student->class_id && $student->section_id) {
            $keys[] = [
                'school_id' => $student->school_id,
                'academic_id' => $student->academic_id,
                'class_id' => $student->class_id,
                'section_id' => $student->section_id,
            ];
        }

        StudentRollNumberService::renumberSections($keys);
    }
}
