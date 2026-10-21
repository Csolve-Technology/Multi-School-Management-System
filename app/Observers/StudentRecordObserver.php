<?php

namespace App\Observers;

use App\Models\StudentRecord;
use App\Services\StudentRollNumberService;

class StudentRecordObserver
{
    public function created(StudentRecord $record): void
    {
        if (StudentRollNumberService::isRenumbering()) {
            return;
        }

        $key = StudentRollNumberService::sectionKeyFromRecord($record);
        if ($key) {
            StudentRollNumberService::renumberSections([$key]);
        }
    }

    public function updated(StudentRecord $record): void
    {
        if (StudentRollNumberService::isRenumbering()) {
            return;
        }

        $relevant = [
            'class_id',
            'section_id',
            'academic_id',
            'school_id',
            'active_status',
            'student_id',
            'is_promote',
        ];

        if (!$record->wasChanged($relevant)) {
            return;
        }

        $keys = [];
        $keys[] = [
            'school_id' => $record->getOriginal('school_id') ?? $record->school_id,
            'academic_id' => $record->getOriginal('academic_id') ?? $record->academic_id,
            'class_id' => $record->getOriginal('class_id') ?? $record->class_id,
            'section_id' => $record->getOriginal('section_id') ?? $record->section_id,
        ];
        $keys[] = StudentRollNumberService::sectionKeyFromRecord($record);

        StudentRollNumberService::renumberSections(array_filter($keys));
    }

    public function deleted(StudentRecord $record): void
    {
        if (StudentRollNumberService::isRenumbering()) {
            return;
        }

        $key = StudentRollNumberService::sectionKeyFromRecord($record);
        if ($key) {
            StudentRollNumberService::renumberSections([$key]);
        }
    }
}
