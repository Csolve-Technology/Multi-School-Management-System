<?php

namespace App\Services;

use App\Imports\StudentsImport;
use App\Models\StudentRecord;
use App\SmAcademicYear;
use App\SmParent;
use App\SmStudent;
use App\StudentBulkTemporary;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Modules\University\Entities\UnAcademicYear;
use PhpOffice\PhpSpreadsheet\IOFactory;

class StudentBulkImportService
{
    /** @var array<int, string> */
    public const REQUIRED_HEADERS = [
        'admission_number',
        'first_name',
    ];

    /**
     * Raise PHP limits so large school imports do not hit request timeouts.
     */
    public function prepareRuntime(): void
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');
    }

    /**
     * Validate spreadsheet headers against the official sample columns.
     *
     * @return list<string> Error messages (empty = OK)
     */
    public function validateSpreadsheetHeaders(UploadedFile $file): array
    {
        $errors = [];
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (!in_array($extension, ['csv', 'xls', 'xlsx'], true)) {
            return ['The file must be a file of type: xlsx, csv or xls.'];
        }

        if (in_array($extension, ['xlsx', 'xlsm'], true) && function_exists('excelZipExtensionAvailable') && !excelZipExtensionAvailable()) {
            return [
                'PHP zip / ZipArchive is not enabled on this server, so .xlsx imports will fail. '
                . 'Please upload a .csv or .xls file, or enable the zip extension.',
            ];
        }

        try {
            $path = $file->getRealPath() ?: $file->getPathname();
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            if (method_exists($reader, 'setReadEmptyCells')) {
                $reader->setReadEmptyCells(false);
            }
            $spreadsheet = $reader->load($path);
            $row = $spreadsheet->getActiveSheet()->rangeToArray('A1:AZ1', null, true, false)[0] ?? [];
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        } catch (\Throwable $e) {
            Log::warning('Student bulk header read failed', ['error' => $e->getMessage()]);
            return ['Could not read the spreadsheet. Please use the official sample file and try again.'];
        }

        $headers = [];
        foreach ($row as $cell) {
            $slug = $this->slugHeader($cell);
            if ($slug !== '') {
                $headers[] = $slug;
            }
        }

        if ($headers === []) {
            return ['The first row must contain column headers matching the sample file.'];
        }

        $missing = [];
        foreach (self::REQUIRED_HEADERS as $required) {
            if (!in_array($required, $headers, true)) {
                $missing[] = $required;
            }
        }

        if ($missing !== []) {
            $errors[] = 'Missing required column(s): ' . implode(', ', $missing)
                . '. Download the sample file and keep the header row unchanged.';
        }

        return $errors;
    }

    /**
     * Import uploaded rows into temporary table for the current admin user.
     */
    public function stageUpload(UploadedFile $file): void
    {
        $userId = (int) Auth::id();
        StudentBulkTemporary::where('user_id', $userId)->delete();

        excelImportUploadedFile(new StudentsImport, $file);
    }

    /**
     * Process staged rows for the authenticated school.
     *
     * @param  object|null  $admissionController  Optional controller for fees/subject helpers
     * @return array{imported:int,skipped:int,errors:list<string>,message:string}
     */
    public function processStagedRows(Request $request, $admissionController = null): array
    {
        $userId = (int) Auth::id();
        $schoolId = (int) Auth::user()->school_id;
        $rows = StudentBulkTemporary::where('user_id', $userId)->orderBy('id')->get();

        if ($rows->isEmpty()) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => ['No student rows found in the file. Add data under the header row and try again.'],
                'message' => 'Import failed',
            ];
        }

        $isUniversity = moduleStatusCheck('University');
        $sessionId = $isUniversity ? (int) $request->un_session_id : (int) $request->session;
        $classId = $isUniversity ? null : (int) $request->class;
        $sectionId = $isUniversity ? null : (int) $request->section;

        $academicYear = $isUniversity
            ? UnAcademicYear::find($request->un_session_id)
            : SmAcademicYear::find($request->session);

        if (!$academicYear) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => ['Selected academic year was not found for this school.'],
                'message' => 'Import failed',
            ];
        }

        $createdAt = ($academicYear->year ?? date('Y')) . '-01-01 12:00:00';

        $existingAdmissions = SmStudent::where('school_id', $schoolId)
            ->pluck('admission_no')
            ->map(static function ($v) {
                return strtolower(trim((string) $v));
            })
            ->filter()
            ->flip()
            ->all();

        $existingEmails = SmStudent::where('school_id', $schoolId)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('email')
            ->map(static function ($v) {
                return strtolower(trim((string) $v));
            })
            ->filter()
            ->flip()
            ->all();

        $existingGuardianEmails = SmParent::where('school_id', $schoolId)
            ->whereNotNull('guardians_email')
            ->where('guardians_email', '!=', '')
            ->pluck('guardians_email')
            ->map(static function ($v) {
                return strtolower(trim((string) $v));
            })
            ->filter()
            ->flip()
            ->all();

        $existingRolls = [];
        if (!$isUniversity && $classId && $sectionId) {
            $existingRolls = StudentRecord::where('school_id', $schoolId)
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('academic_id', $sessionId)
                ->whereNotNull('roll_no')
                ->where('roll_no', '!=', '')
                ->pluck('roll_no')
                ->map(static function ($v) {
                    return strtolower(trim((string) $v));
                })
                ->filter()
                ->flip()
                ->all();
        }

        $studentLimit = null;
        $activeStudentCount = 0;
        if (function_exists('isSubscriptionEnabled') && isSubscriptionEnabled()) {
            $activeStudentCount = SmStudent::where('school_id', $schoolId)->where('active_status', 1)->count();
            if (class_exists(\Modules\Saas\Entities\SmPackagePlan::class) && function_exists('saasDomain') && saasDomain() != 'school') {
                $studentLimit = (int) \Modules\Saas\Entities\SmPackagePlan::student_limit();
            }
        }

        $chatGroups = collect();
        if (!$isUniversity && $classId && $sectionId && class_exists(\Modules\Chat\Entities\Group::class)) {
            $chatGroups = \Modules\Chat\Entities\Group::where([
                'class_id' => $classId,
                'section_id' => $sectionId,
                'academic_id' => $sessionId,
                'school_id' => $schoolId,
            ])->get();
        }

        $seenAdmissions = [];
        $seenEmails = [];
        $seenGuardianEmails = [];
        $seenRolls = [];
        $errors = [];
        $eligible = [];

        // Validate every row first. Any error aborts the whole import (all-or-nothing).
        foreach ($rows as $index => $row) {
            $excelRow = $index + 2;
            $admission = trim((string) $row->admission_number);
            $firstName = trim((string) $row->first_name);
            $email = strtolower(trim((string) $row->email));
            $guardianEmail = strtolower(trim((string) $row->guardian_email));
            $roll = trim((string) $row->roll_no);
            $rowHasError = false;

            if ($admission === '') {
                $errors[] = "Row {$excelRow}: Admission number is required.";
                $rowHasError = true;
            }
            if ($firstName === '') {
                $errors[] = "Row {$excelRow}: First name is required"
                    . ($admission !== '' ? " (admission {$admission})" : '') . '.';
                $rowHasError = true;
            }

            $admissionKey = $admission !== '' ? strtolower($admission) : null;
            if ($admissionKey !== null) {
                if (isset($seenAdmissions[$admissionKey])) {
                    $errors[] = "Row {$excelRow}: Duplicate admission number \"{$admission}\" in the file.";
                    $rowHasError = true;
                } elseif (isset($existingAdmissions[$admissionKey])) {
                    $errors[] = "Row {$excelRow}: Admission number \"{$admission}\" already exists for this school.";
                    $rowHasError = true;
                }
                $seenAdmissions[$admissionKey] = true;
            }

            if ($email !== '') {
                if (isset($seenEmails[$email])) {
                    $errors[] = "Row {$excelRow}: Duplicate student email \"{$email}\" in the file.";
                    $rowHasError = true;
                } elseif (isset($existingEmails[$email])) {
                    $errors[] = "Row {$excelRow}: Student email \"{$email}\" already exists for this school.";
                    $rowHasError = true;
                }
                $seenEmails[$email] = true;
            }

            if ($guardianEmail !== '') {
                if (isset($seenGuardianEmails[$guardianEmail])) {
                    $errors[] = "Row {$excelRow}: Duplicate guardian email \"{$guardianEmail}\" in the file.";
                    $rowHasError = true;
                } elseif (isset($existingGuardianEmails[$guardianEmail])) {
                    $errors[] = "Row {$excelRow}: Guardian email \"{$guardianEmail}\" already exists for this school.";
                    $rowHasError = true;
                }
                $seenGuardianEmails[$guardianEmail] = true;
            }

            if ($roll !== '') {
                $rollKey = strtolower($roll);
                if (isset($seenRolls[$rollKey])) {
                    $errors[] = "Row {$excelRow}: Duplicate roll number \"{$roll}\" in the file.";
                    $rowHasError = true;
                } elseif (isset($existingRolls[$rollKey])) {
                    $errors[] = "Row {$excelRow}: Roll number \"{$roll}\" already exists in this class/section for the selected year.";
                    $rowHasError = true;
                }
                $seenRolls[$rollKey] = true;
            }

            if (!$rowHasError) {
                $eligible[] = ['excel_row' => $excelRow, 'row' => $row];
            }
        }

        if ($studentLimit !== null && count($eligible) > 0
            && ($activeStudentCount + count($eligible)) > $studentLimit) {
            $remaining = max(0, $studentLimit - $activeStudentCount);
            $errors[] = "This file has " . count($eligible) . " valid student row(s), but only {$remaining} seat(s) remain under the subscription limit. Import stopped; no students were saved.";
        }

        // All-or-nothing: any validation error blocks database inserts entirely.
        if ($errors !== []) {
            StudentBulkTemporary::where('user_id', $userId)->delete();
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => $errors,
                'message' => 'Import stopped. Fix all validation errors and upload the file again. No students were saved.',
            ];
        }

        if ($eligible === []) {
            StudentBulkTemporary::where('user_id', $userId)->delete();
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => ['No student rows found in the file. Add data under the header row and try again.'],
                'message' => 'Import failed',
            ];
        }

        $imported = 0;
        $passwordHash = Hash::make('123456');

        DB::beginTransaction();
        try {
            foreach ($eligible as $item) {
                $excelRow = $item['excel_row'];
                /** @var StudentBulkTemporary $value */
                $value = $item['row'];

                try {
                    $this->createStudentFromRow(
                        $request,
                        $value,
                        $schoolId,
                        $sessionId,
                        $classId,
                        $sectionId,
                        $isUniversity,
                        $createdAt,
                        $passwordHash,
                        $chatGroups,
                        $admissionController
                    );
                    $imported++;
                } catch (\Throwable $e) {
                    Log::error('Student bulk row failed', [
                        'school_id' => $schoolId,
                        'excel_row' => $excelRow,
                        'admission' => $value->admission_number,
                        'error' => $e->getMessage(),
                    ]);
                    throw new \RuntimeException(
                        "Row {$excelRow}: Could not save student \"{$value->admission_number}\". " . $this->safeMessage($e),
                        0,
                        $e
                    );
                }
            }

            StudentBulkTemporary::where('user_id', $userId)->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            StudentBulkTemporary::where('user_id', $userId)->delete();
            throw $e;
        }

        return [
            'imported' => $imported,
            'skipped' => 0,
            'errors' => [],
            'message' => "Successfully imported {$imported} student(s).",
        ];
    }

    public function cleanupTemps(): void
    {
        if (Auth::check()) {
            StudentBulkTemporary::where('user_id', Auth::id())->delete();
        }
    }

    public function safeMessage(\Throwable $e): string
    {
        if (function_exists('excelImportErrorMessage')) {
            $msg = excelImportErrorMessage($e);
            if ($msg !== 'Operation Failed') {
                return $msg;
            }
        }

        $raw = trim($e->getMessage());
        if ($raw === '') {
            return 'Unexpected server error while importing students.';
        }

        // Keep messages readable; strip SQL noise when possible
        if (stripos($raw, 'Integrity constraint') !== false || stripos($raw, 'Duplicate entry') !== false) {
            if (preg_match("/Duplicate entry '([^']+)'/", $raw, $m)) {
                return "Duplicate value in database: {$m[1]}.";
            }
            return 'A duplicate or invalid value blocked the import. Check admission numbers and emails.';
        }

        return \Illuminate\Support\Str::limit($raw, 300);
    }

    private function slugHeader($value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
        return trim($value, '_');
    }

    private function createStudentFromRow(
        Request $request,
        StudentBulkTemporary $value,
        int $schoolId,
        int $sessionId,
        ?int $classId,
        ?int $sectionId,
        bool $isUniversity,
        string $createdAt,
        string $passwordHash,
        $chatGroups,
        $admissionController = null
    ): void {
        $middleName = trim((string) ($value->middle_name ?? ''));
        $fullName = trim(implode(' ', array_filter([
            trim((string) $value->first_name),
            $middleName,
            trim((string) $value->last_name),
        ], static function ($part) {
            return $part !== '';
        })));
        $mobile = $this->nullableString($value->mobile);
        $email = $this->nullableString($value->email);

        $userStu = new User();
        $userStu->role_id = 2;
        $userStu->full_name = $fullName;
        $userStu->username = $mobile ?: ($email ?: (string) $value->admission_number);
        $userStu->email = $email;
        $userStu->phone_number = $mobile;
        $userStu->school_id = $schoolId;
        $userStu->password = $passwordHash;
        $userStu->created_at = $createdAt;
        $userStu->save();

        $parentInfo = ($value->father_name || $value->father_phone || $value->mother_name || $value->mother_phone
            || $value->guardian_email || $value->guardian_phone || $value->guardian_name);
        $userIdParent = null;
        $parentId = null;

        if ($value->guardian_email || $value->guardian_phone) {
            $userParent = new User();
            $userParent->role_id = 3;
            $userParent->full_name = $value->guardian_name ?: ($value->father_name ?: ('Guardian of ' . $value->admission_number));
            $guardianEmail = $this->nullableString($value->guardian_email);
            $guardianPhone = $this->nullableString($value->guardian_phone);
            $userParent->username = $guardianPhone ?: ($guardianEmail ?: ('par_' . $value->admission_number));
            $userParent->email = $guardianEmail;
            $userParent->phone_number = $guardianPhone;
            $userParent->password = $passwordHash;
            $userParent->school_id = $schoolId;
            $userParent->created_at = $createdAt;
            $userParent->save();
            $userIdParent = $userParent->id;
        }

        if ($parentInfo) {
            [$relationFull, $relation] = $this->resolveGuardianRelation($value);

            $parent = new SmParent();
            $parent->guardians_relation = $relationFull;
            $parent->relation = $relation;
            $parent->user_id = $userIdParent;
            $parent->fathers_name = $value->father_name;
            $parent->fathers_mobile = $value->father_phone;
            $parent->fathers_occupation = $value->father_occupation;
            $parent->mothers_name = $value->mother_name;
            $parent->mothers_mobile = $value->mother_phone;
            $parent->mothers_occupation = $value->mother_occupation;
            $parent->guardians_name = $value->guardian_name;
            $parent->guardians_mobile = $value->guardian_phone;
            $parent->guardians_occupation = $value->guardian_occupation;
            $parent->guardians_address = $value->guardian_address;
            $parent->guardians_email = $value->guardian_email;
            $parent->school_id = $schoolId;
            $parent->academic_id = $sessionId;
            $parent->created_at = $createdAt;
            $parent->save();
            $parentId = $parent->id;
        }

        $student = new SmStudent();
        $student->session_id = $sessionId;
        $student->user_id = $userStu->id;
        $student->parent_id = $parentId;
        $student->role_id = 2;
        $student->admission_no = $value->admission_number;
        $student->roll_no = $value->roll_no;
        $student->first_name = $value->first_name;
        if (\Schema::hasColumn('sm_students', 'middle_name')) {
            $student->middle_name = $middleName !== '' ? $middleName : null;
        }
        $student->last_name = $value->last_name;
        $student->full_name = $fullName;
        $student->gender_id = $this->nullableId($value->gender);
        $student->date_of_birth = $this->normalizeDate($value->date_of_birth);
        $student->caste = $value->caste;
        $student->email = $email;
        $student->mobile = $mobile;
        $student->admission_date = $this->normalizeDate($value->admission_date) ?: date('Y-m-d');
        $student->bloodgroup_id = $this->nullableId($value->blood_group);
        $student->religion_id = $this->nullableId($value->religion);
        $student->height = $value->height;
        $student->weight = $value->weight;
        $student->current_address = $value->current_address;
        $student->permanent_address = $value->permanent_address;
        $student->national_id_no = $value->national_identification_no;
        $student->local_id_no = $value->local_identification_no;
        $student->bank_account_no = $value->bank_account_no;
        $student->bank_name = $value->bank_name;
        $student->previous_school_details = $value->previous_school_details;
        $student->aditional_notes = $value->note;
        $student->school_id = $schoolId;
        $student->academic_id = $sessionId;
        if ($isUniversity) {
            $student->un_academic_id = $request->un_academic_id;
        }
        $student->created_at = $createdAt;
        $student->save();

        $this->insertBulkStudentRecord(
            $request,
            $student,
            $value->roll_no,
            $schoolId,
            $sessionId,
            $classId,
            $sectionId,
            $isUniversity,
            $chatGroups,
            $admissionController
        );
    }

    private function insertBulkStudentRecord(
        Request $request,
        SmStudent $student,
        $rollNo,
        int $schoolId,
        int $sessionId,
        ?int $classId,
        ?int $sectionId,
        bool $isUniversity,
        $chatGroups,
        $admissionController = null
    ): void {
        StudentRecord::when($isUniversity, function ($query) {
            $query->where('un_academic_id', getAcademicId());
        }, function ($query) {
            $query->where('academic_id', getAcademicId());
        })->where('student_id', $student->id)
            ->where('school_id', $schoolId)
            ->update(['is_default' => 0]);

        $studentRecord = new StudentRecord();
        $studentRecord->student_id = $student->id;
        if ($rollNo !== null && $rollNo !== '') {
            $studentRecord->roll_no = $rollNo;
        }
        $studentRecord->is_promote = 0;
        $studentRecord->is_default = 1;

        if ($isUniversity) {
            $studentRecord->un_academic_id = $request->un_academic_id;
            $studentRecord->un_section_id = $request->un_section_id;
            $studentRecord->un_session_id = $request->un_session_id;
            $studentRecord->un_department_id = $request->un_department_id;
            $studentRecord->un_faculty_id = $request->un_faculty_id;
            $studentRecord->un_semester_id = $request->un_semester_id;
            $studentRecord->un_semester_label_id = $request->un_semester_label_id;
        } else {
            $studentRecord->class_id = $classId;
            $studentRecord->section_id = $sectionId;
            $studentRecord->session_id = $sessionId;
        }

        $studentRecord->school_id = $schoolId;
        $studentRecord->academic_id = $sessionId;
        $studentRecord->save();

        if ($isUniversity && $admissionController && method_exists($admissionController, 'assignSubjectStudent')) {
            try {
                $admissionController->assignSubjectStudent($studentRecord, [], null);
            } catch (\Throwable $e) {
                Log::warning('Bulk import university subject assign skipped', ['error' => $e->getMessage()]);
            }
        }

        if ($admissionController && function_exists('directFees') && directFees() && method_exists($admissionController, 'assignDirectFees')) {
            try {
                $admissionController->assignDirectFees($studentRecord->id, $studentRecord->class_id, $studentRecord->section_id, null);
            } catch (\Throwable $e) {
                Log::warning('Bulk import direct fees assign skipped', ['error' => $e->getMessage()]);
            }
        }

        if ($chatGroups && $chatGroups->count() && function_exists('createGroupUser')) {
            foreach ($chatGroups as $group) {
                createGroupUser($group, $student->user_id, 2, Auth::id());
            }
        }
    }

    private function resolveGuardianRelation(StudentBulkTemporary $value): array
    {
        $raw = strtolower(trim((string) ($value->guardian_relation ?? '')));
        if ($raw === 'f' || $raw === 'father') {
            return ['Father', 'F'];
        }
        if ($raw === 'm' || $raw === 'mother') {
            return ['Mother', 'M'];
        }
        return ['Other', 'O'];
    }

    private function nullableString($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function nullableId($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    private function normalizeDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (function_exists('parseImportDate')) {
            return parseImportDate($value);
        }
        $ts = strtotime((string) $value);
        if ($ts === false) {
            return null;
        }
        $formatted = date('Y-m-d', $ts);
        return $formatted === '1970-01-01' ? null : $formatted;
    }
}
