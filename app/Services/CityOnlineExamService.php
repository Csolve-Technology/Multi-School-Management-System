<?php

namespace App\Services;

use App\CityOnlineExam;
use App\CityOnlineExamTarget;
use App\SmAssignSubject;
use App\SmClass;
use App\SmGeneralSettings;
use App\SmOnlineExam;
use App\SmQuestionGroup;
use App\SmSchool;
use App\SmSection;
use App\SmSubject;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CityOnlineExamService
{
    public function citySchools()
    {
        $platformId = function_exists('cityPlatformSchoolId') ? cityPlatformSchoolId() : 0;

        return SmSchool::where('active_status', 1)
            ->when($platformId, function ($query) use ($platformId) {
                $query->where('id', '!=', $platformId);
            })
            ->orderBy('school_name')
            ->get(['id', 'school_name']);
    }

    public function schoolAcademicId(int $schoolId): ?int
    {
        $settings = SmGeneralSettings::withoutGlobalScopes()->where('school_id', $schoolId)->first();
        if (!$settings) {
            return null;
        }

        return (int) ($settings->session_id ?: $settings->academic_id) ?: null;
    }

    public function classesForSchool(int $schoolId)
    {
        $academicId = $this->schoolAcademicId($schoolId);

        return SmClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->when($academicId, function ($query) use ($academicId) {
                $query->where('academic_id', $academicId);
            })
            ->orderBy('class_name')
            ->get(['id', 'class_name']);
    }

    public function subjectsForClass(int $schoolId, int $classId)
    {
        $academicId = $this->schoolAcademicId($schoolId);
        $subjectIds = SmAssignSubject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->when($academicId, function ($query) use ($academicId) {
                $query->where('academic_id', $academicId);
            })
            ->pluck('subject_id')
            ->unique()
            ->filter()
            ->all();

        return SmSubject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('id', $subjectIds ?: [0])
            ->orderBy('subject_name')
            ->get(['id', 'subject_name']);
    }

    public function sectionsForClass(int $schoolId, int $classId, ?int $subjectId = null)
    {
        $academicId = $this->schoolAcademicId($schoolId);
        $sectionIds = SmAssignSubject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('class_id', $classId)
            ->when($subjectId, function ($query) use ($subjectId) {
                $query->where('subject_id', $subjectId);
            })
            ->when($academicId, function ($query) use ($academicId) {
                $query->where('academic_id', $academicId);
            })
            ->pluck('section_id')
            ->unique()
            ->filter()
            ->all();

        return SmSection::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('id', $sectionIds ?: [0])
            ->orderBy('section_name')
            ->get(['id', 'section_name']);
    }

    public function createFromRequest(Request $request): CityOnlineExam
    {
        return DB::transaction(function () use ($request) {
            $cityExam = new CityOnlineExam();
            $this->fillCityExam($cityExam, $request);
            $cityExam->status = 0;
            $cityExam->created_by = Auth::id();
            $cityExam->save();

            foreach ($this->validatedTargets($request) as $target) {
                $schoolExam = $this->createSchoolExam($cityExam, $target);
                CityOnlineExamTarget::create([
                    'city_online_exam_id' => $cityExam->id,
                    'school_id' => $target['school_id'],
                    'class_id' => $target['class_id'],
                    'subject_id' => $target['subject_id'],
                    'section_ids' => json_encode($target['section_ids']),
                    'online_exam_id' => $schoolExam->id,
                    'academic_id' => $schoolExam->academic_id,
                ]);
            }

            return $cityExam->fresh('targets');
        });
    }

    public function importQuestions(CityOnlineExam $cityExam, UploadedFile $file, OnlineExamQuestionImporter $importer): array
    {
        $imported = 0;
        $errors = [];

        foreach ($cityExam->targets as $target) {
            $exam = $this->schoolExam($target);
            if (!$exam) {
                $errors[] = 'A selected school exam is missing.';
                continue;
            }
            if ((int) $exam->status === 1) {
                $errors[] = optional($target->school)->school_name . ': questions cannot be imported after publish.';
                continue;
            }

            $groupId = $this->questionGroupId((int) $target->school_id, (int) $target->academic_id, $cityExam->title);
            $result = $importer->import($exam, $file, $groupId);
            if ($result['errors'] !== []) {
                return ['imported' => 0, 'errors' => $result['errors']];
            }
            $imported = max($imported, (int) $result['imported']);
        }

        return ['imported' => $imported, 'errors' => $errors];
    }

    public function publish(CityOnlineExam $cityExam): array
    {
        $published = [];
        foreach ($cityExam->targets as $target) {
            $exam = $this->schoolExam($target);
            if (!$exam) {
                continue;
            }
            if (empty($exam->exam_code)) {
                $exam->exam_code = SmOnlineExam::generateUniqueExamCode((int) $exam->school_id);
            }
            $exam->status = 1;
            $exam->save();
            $published[] = $exam;
        }

        $cityExam->status = 1;
        $cityExam->save();

        return $published;
    }

    public function schoolExam(CityOnlineExamTarget $target): ?SmOnlineExam
    {
        if (!$target->online_exam_id) {
            return null;
        }

        return SmOnlineExam::withoutGlobalScopes()
            ->where('id', $target->online_exam_id)
            ->where('school_id', $target->school_id)
            ->first();
    }

    private function fillCityExam(CityOnlineExam $cityExam, Request $request): void
    {
        $cityExam->title = $request->title;
        $cityExam->date = date('Y-m-d', strtotime($request->date));
        $cityExam->start_time = date('H:i:s', strtotime($request->start_time));
        $cityExam->end_time = date('H:i:s', strtotime($request->end_time));
        $cityExam->end_date_time = date('Y-m-d H:i:s', strtotime(($request->end_date ?: $request->date) . ' ' . $request->end_time));
        $cityExam->percentage = $request->percentage;
        $cityExam->instruction = $request->instruction;
        $cityExam->auto_mark = $request->boolean('auto_mark') ? 1 : 0;
        $cityExam->shuffle_enabled = $request->boolean('shuffle_enabled') ? 1 : 0;
        $cityExam->shuffle_times = max(1, min(10, (int) $request->input('shuffle_times', 4)));
        $cityExam->security_enabled = $request->boolean('security_enabled') ? 1 : 0;
        $cityExam->security_max_violations = max(1, min(20, (int) $request->input('security_max_violations', 3)));
        $action = (string) $request->input('security_violation_action', 'submit');
        $cityExam->security_violation_action = in_array($action, ['submit', 'lock'], true) ? $action : 'submit';
        $cityExam->security_count_tab_hidden = $request->boolean('security_count_tab_hidden') ? 1 : 0;
        $cityExam->security_count_focus_lost = $request->boolean('security_count_focus_lost') ? 1 : 0;
        $cityExam->security_count_copy_paste = $request->boolean('security_count_copy_paste') ? 1 : 0;
        $cityExam->security_focus_grace_seconds = max(0, min(30, (int) $request->input('security_focus_grace_seconds', \App\SmOnlineExam::SECURITY_FOCUS_GRACE_SECONDS)));
        $cityExam->security_block_clipboard = $request->boolean('security_block_clipboard') ? 1 : 0;
        $cityExam->security_block_selection = $request->boolean('security_block_selection') ? 1 : 0;
    }

    private function validatedTargets(Request $request): array
    {
        $schoolIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('school_ids', [])))));
        $allowed = $this->citySchools()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $targets = [];

        foreach ($schoolIds as $schoolId) {
            if (!in_array($schoolId, $allowed, true)) {
                throw new \InvalidArgumentException('A selected school is not available.');
            }
            $classId = (int) $request->input('class_id.' . $schoolId);
            $subjectId = (int) $request->input('subject_id.' . $schoolId);
            $class = $this->classesForSchool($schoolId)->firstWhere('id', $classId);
            $subject = $this->subjectsForClass($schoolId, $classId)->firstWhere('id', $subjectId);
            if (!$class || !$subject) {
                throw new \InvalidArgumentException('Choose a class and subject for each selected school.');
            }

            $availableSections = $this->sectionsForClass($schoolId, $classId, $subjectId)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $sectionIds = array_values(array_intersect(
                array_map('intval', (array) $request->input('section_ids.' . $schoolId, [])),
                $availableSections
            ));
            if ($sectionIds === []) {
                $sectionIds = $availableSections;
            }
            if ($sectionIds === []) {
                throw new \InvalidArgumentException('The selected class has no sections.');
            }

            $targets[] = [
                'school_id' => $schoolId,
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'section_ids' => $sectionIds,
            ];
        }

        if ($targets === []) {
            throw new \InvalidArgumentException('Select at least one school.');
        }

        return $targets;
    }

    private function createSchoolExam(CityOnlineExam $cityExam, array $target): SmOnlineExam
    {
        $academicId = $this->schoolAcademicId($target['school_id']);
        $exam = new SmOnlineExam();
        $exam->title = $cityExam->title;
        $exam->class_id = $target['class_id'];
        $exam->section_id = $target['section_ids'][0];
        $exam->subject_id = $target['subject_id'];
        $exam->date = $cityExam->date;
        $exam->start_time = $cityExam->start_time;
        $exam->end_time = $cityExam->end_time;
        $exam->end_date_time = $cityExam->end_date_time;
        $exam->percentage = $cityExam->percentage;
        $exam->instruction = $cityExam->instruction;
        $exam->status = 0;
        $exam->auto_mark = $cityExam->auto_mark;
        $exam->school_id = $target['school_id'];
        $exam->academic_id = $academicId;
        $exam->security_enabled = $cityExam->security_enabled;
        $exam->security_max_violations = $cityExam->security_max_violations;
        $exam->security_violation_action = $cityExam->security_violation_action;
        $exam->security_count_tab_hidden = $cityExam->security_count_tab_hidden;
        $exam->security_count_focus_lost = $cityExam->security_count_focus_lost;
        $exam->security_count_copy_paste = $cityExam->security_count_copy_paste;
        $exam->security_focus_grace_seconds = $cityExam->security_focus_grace_seconds;
        $exam->security_block_clipboard = $cityExam->security_block_clipboard;
        $exam->security_block_selection = $cityExam->security_block_selection;
        $exam->shuffle_enabled = $cityExam->shuffle_enabled;
        $exam->shuffle_times = $cityExam->shuffle_times;
        $exam->exam_scope = 'city';
        $exam->city_online_exam_id = $cityExam->id;
        $exam->save();
        $exam->syncSections($target['section_ids']);

        return $exam;
    }

    private function questionGroupId(int $schoolId, int $academicId, string $title): int
    {
        $existing = SmQuestionGroup::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('academic_id', $academicId)
            ->where('title', $title)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('sm_question_groups')->insertGetId([
            'title' => $title,
            'school_id' => $schoolId,
            'academic_id' => $academicId,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
