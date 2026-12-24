<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\SmStudent;

class StudentRollNumberService
{
    /** @var bool Prevent observer re-entry while renumbering */
    protected static bool $renumbering = false;

    public static function isRenumbering(): bool
    {
        return self::$renumbering;
    }

    /**
     * Assign sequential roll numbers 1..N within a class-section for a school/year,
     * ordered alphabetically by student name.
     */
    public static function renumberSection(
        ?int $schoolId,
        ?int $academicId,
        ?int $classId,
        ?int $sectionId
    ): void {
        if (self::$renumbering) {
            return;
        }

        if (!$schoolId || !$academicId || !$classId || !$sectionId) {
            return;
        }

        self::$renumbering = true;

        try {
            $records = StudentRecord::query()
                ->where('school_id', $schoolId)
                ->where('academic_id', $academicId)
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('active_status', 1)
                ->whereHas('studentDetail', function ($q) {
                    $q->where('active_status', 1);
                })
                ->with(['studentDetail' => function ($q) {
                    $columns = ['id', 'full_name', 'first_name', 'last_name', 'active_status'];
                    if (\Schema::hasColumn('sm_students', 'middle_name')) {
                        $columns[] = 'middle_name';
                    }
                    $q->select($columns);
                }])
                ->get()
                ->sortBy(function (StudentRecord $record) {
                    $student = $record->studentDetail;
                    if (!$student) {
                        return '';
                    }
                    $name = trim((string) ($student->full_name ?: ($student->first_name . ' ' . $student->last_name)));

                    return mb_strtolower($name);
                }, SORT_NATURAL)
                ->values();

            $roll = 1;
            foreach ($records as $record) {
                $rollValue = (string) $roll;

                if ((string) $record->getRawOriginal('roll_no') !== $rollValue) {
                    StudentRecord::where('id', $record->id)->update(['roll_no' => $rollValue]);
                }

                // Keep sm_students.roll_no in sync for screens that read the student model
                // (multiple_roll = 0). Prefer default record when a student has several.
                $syncStudent = (int) $record->is_default === 1;
                if (!$syncStudent) {
                    $activeCount = StudentRecord::where('student_id', $record->student_id)
                        ->where('active_status', 1)
                        ->count();
                    $syncStudent = $activeCount <= 1;
                }

                if ($syncStudent) {
                    SmStudent::where('id', $record->student_id)
                        ->where(function ($q) use ($roll) {
                            $q->whereNull('roll_no')->orWhere('roll_no', '!=', $roll);
                        })
                        ->update(['roll_no' => $roll]);
                }

                $roll++;
            }
        } finally {
            self::$renumbering = false;
        }
    }

    /**
     * Renumber every active class-section group, optionally limited to one school.
     */
    public static function renumberAll(?int $schoolId = null): int
    {
        $query = StudentRecord::query()
            ->select('school_id', 'academic_id', 'class_id', 'section_id')
            ->where('active_status', 1)
            ->whereNotNull('class_id')
            ->whereNotNull('section_id')
            ->whereNotNull('academic_id')
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->groupBy('school_id', 'academic_id', 'class_id', 'section_id');

        $groups = $query->get();
        $count = 0;

        foreach ($groups as $group) {
            self::renumberSection(
                (int) $group->school_id,
                (int) $group->academic_id,
                (int) $group->class_id,
                (int) $group->section_id
            );
            $count++;
        }

        return $count;
    }

    /**
     * Renumber all sections associated with a student (current and previous keys).
     *
     * @param  array<int, array{school_id?:mixed,academic_id?:mixed,class_id?:mixed,section_id?:mixed}>  $sectionKeys
     */
    public static function renumberSections(array $sectionKeys): void
    {
        $seen = [];

        foreach ($sectionKeys as $key) {
            $schoolId = isset($key['school_id']) ? (int) $key['school_id'] : null;
            $academicId = isset($key['academic_id']) ? (int) $key['academic_id'] : null;
            $classId = isset($key['class_id']) ? (int) $key['class_id'] : null;
            $sectionId = isset($key['section_id']) ? (int) $key['section_id'] : null;

            $fingerprint = implode(':', [$schoolId, $academicId, $classId, $sectionId]);
            if (isset($seen[$fingerprint])) {
                continue;
            }
            $seen[$fingerprint] = true;

            self::renumberSection($schoolId, $academicId, $classId, $sectionId);
        }
    }

    public static function sectionKeyFromRecord(?StudentRecord $record): ?array
    {
        if (!$record) {
            return null;
        }

        return [
            'school_id' => $record->school_id,
            'academic_id' => $record->academic_id,
            'class_id' => $record->class_id,
            'section_id' => $record->section_id,
        ];
    }
}
