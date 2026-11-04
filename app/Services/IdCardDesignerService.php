<?php

namespace App\Services;

use App\SmAcademicYear;
use App\SmStudent;
use App\SmStudentIdCard;
use Illuminate\Support\Facades\Auth;

class IdCardDesignerService
{
    public static function isEnabled(?int $schoolId = null): bool
    {
        $schoolId = $schoolId ?: (Auth::check() ? (int) Auth::user()->school_id : (int) optional(app('school'))->id);
        if (!$schoolId) {
            return false;
        }

        $gs = generalSetting();
        if ($gs && (int) ($gs->enable_advanced_id_card ?? 0) === 1 && (int) $gs->school_id === $schoolId) {
            return true;
        }

        // Fallback: read without relying on cached generalSetting object shape.
        try {
            $flag = \DB::table('sm_general_settings')
                ->where('school_id', $schoolId)
                ->value('enable_advanced_id_card');
            return (int) $flag === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function fieldCatalog(): array
    {
        return [
            'student_name' => ['label' => 'Name', 'side' => 'front'],
            'admission_no' => ['label' => 'Admission No', 'side' => 'front'],
            'class' => ['label' => 'Grade and Section', 'side' => 'front'],
            'gender' => ['label' => 'Gender', 'side' => 'front'],
            'student_address' => ['label' => 'Address', 'side' => 'front'],
            'dob' => ['label' => 'Birth Year', 'side' => 'front'],
            'fan' => ['label' => 'FAN', 'side' => 'front'],
            'blood' => ['label' => 'Blood Group', 'side' => 'front'],
            'father_name' => ['label' => 'Father Name', 'side' => 'front'],
            'mother_name' => ['label' => 'Mother Name', 'side' => 'front'],
            'phone_number' => ['label' => 'Phone', 'side' => 'front'],
            'student_photo' => ['label' => 'Student Photo', 'side' => 'front', 'type' => 'image'],
            'school_logo' => ['label' => 'School Logo', 'side' => 'front', 'type' => 'image'],
            'school_name' => ['label' => 'School Name', 'side' => 'front', 'type' => 'text'],
            'id_title' => ['label' => 'STUDENT ID', 'side' => 'front', 'type' => 'text'],
            'guardian_name' => ['label' => 'Guardian Name', 'side' => 'back'],
            'guardian_phone' => ['label' => 'Phone Number', 'side' => 'back'],
            'academic_year' => ['label' => 'Academic Year', 'side' => 'back'],
            'guardian_photo' => ['label' => 'Guardian Photo', 'side' => 'back', 'type' => 'image'],
            'stamp' => ['label' => 'Stamp', 'side' => 'back', 'type' => 'image'],
            'signature' => ['label' => 'Signature', 'side' => 'back', 'type' => 'image'],
            'qr_code' => ['label' => 'QR Code', 'side' => 'back', 'type' => 'qr'],
            'website' => ['label' => 'Website', 'side' => 'back', 'type' => 'text'],
        ];
    }

    public static function defaultLayout(): array
    {
        $w = config('id_card.card_defaults.width_mm', 86);
        $h = config('id_card.card_defaults.height_mm', 54);

        return [
            'card' => ['width_mm' => $w, 'height_mm' => $h],
            'front' => [
                ['id' => 'school_logo', 'type' => 'image', 'x' => 3, 'y' => 2, 'w' => 11, 'h' => 11, 'visible' => true],
                ['id' => 'school_name', 'type' => 'text', 'x' => 16, 'y' => 2, 'w' => 55, 'h' => 8, 'fontSize' => 8, 'align' => 'center', 'visible' => true],
                ['id' => 'id_title', 'type' => 'text', 'x' => 30, 'y' => 10, 'w' => 30, 'h' => 4, 'fontSize' => 8, 'align' => 'center', 'visible' => true],
                ['id' => 'student_photo', 'type' => 'image', 'x' => 4, 'y' => 16, 'w' => 18, 'h' => 18, 'style' => 'round', 'visible' => true],
                ['id' => 'student_name', 'type' => 'field', 'field' => 'student_name', 'label' => 'Name', 'x' => 25, 'y' => 16, 'w' => 55, 'h' => 5, 'fontSize' => 8, 'visible' => true],
                ['id' => 'admission_no', 'type' => 'field', 'field' => 'admission_no', 'label' => 'Admission No', 'x' => 25, 'y' => 21, 'w' => 55, 'h' => 5, 'fontSize' => 7, 'visible' => true],
                ['id' => 'class', 'type' => 'field', 'field' => 'class', 'label' => 'Grade and Section', 'x' => 25, 'y' => 26, 'w' => 55, 'h' => 5, 'fontSize' => 7, 'visible' => true],
                ['id' => 'gender', 'type' => 'field', 'field' => 'gender', 'label' => 'Gender', 'x' => 25, 'y' => 31, 'w' => 55, 'h' => 5, 'fontSize' => 7, 'visible' => true],
                ['id' => 'student_address', 'type' => 'field', 'field' => 'student_address', 'label' => 'Address', 'x' => 25, 'y' => 36, 'w' => 55, 'h' => 5, 'fontSize' => 7, 'visible' => true],
                ['id' => 'dob', 'type' => 'field', 'field' => 'dob', 'label' => 'Birth Year', 'x' => 25, 'y' => 41, 'w' => 55, 'h' => 5, 'fontSize' => 7, 'visible' => true],
                ['id' => 'fan', 'type' => 'field', 'field' => 'fan', 'label' => 'FAN', 'x' => 40, 'y' => 46, 'w' => 42, 'h' => 6, 'fontSize' => 7, 'visible' => true],
            ],
            'back' => [
                ['id' => 'guardian_name', 'type' => 'field', 'field' => 'guardian_name', 'label' => 'Guardian Name', 'x' => 5, 'y' => 6, 'w' => 50, 'h' => 5, 'fontSize' => 8, 'visible' => true],
                ['id' => 'guardian_phone', 'type' => 'field', 'field' => 'guardian_phone', 'label' => 'Phone Number', 'x' => 5, 'y' => 12, 'w' => 50, 'h' => 5, 'fontSize' => 8, 'visible' => true],
                ['id' => 'academic_year', 'type' => 'field', 'field' => 'academic_year', 'label' => 'Academic Year', 'x' => 5, 'y' => 18, 'w' => 50, 'h' => 5, 'fontSize' => 8, 'visible' => true],
                ['id' => 'stamp', 'type' => 'image', 'x' => 8, 'y' => 28, 'w' => 16, 'h' => 16, 'visible' => true],
                ['id' => 'signature', 'type' => 'image', 'x' => 28, 'y' => 34, 'w' => 22, 'h' => 10, 'visible' => true],
                ['id' => 'qr_code', 'type' => 'qr', 'x' => 58, 'y' => 26, 'w' => 20, 'h' => 20, 'visible' => true],
                ['id' => 'website', 'type' => 'text', 'x' => 48, 'y' => 48, 'w' => 34, 'h' => 4, 'fontSize' => 7, 'align' => 'right', 'visible' => true],
            ],
        ];
    }

    public static function layoutFor(SmStudentIdCard $card): array
    {
        if (!empty($card->layout_json)) {
            $decoded = json_decode($card->layout_json, true);
            if (is_array($decoded) && isset($decoded['front'], $decoded['back'])) {
                return $decoded;
            }
        }
        return self::defaultLayout();
    }

    public static function resolveStudentValues(SmStudent $student, ?SmStudentIdCard $card = null): array
    {
        $record = $student->studentRecord
            ?? $student->studentRecords()->where('academic_id', getAcademicId())->where('active_status', 1)->first()
            ?? $student->studentRecords()->first();

        $classSection = '';
        if ($record && $record->class) {
            $classSection = trim($record->class->class_name . (optional($record->section)->section_name ?? ''));
        }

        $yearName = '';
        $yearId = $record->academic_id ?? getAcademicId();
        if ($yearId) {
            $year = SmAcademicYear::withoutGlobalScopes()->find($yearId);
            $yearName = $year->year ?? $year->title ?? '';
        }

        $parents = $student->parents;
        $guardianName = $parents->guardians_name ?? $parents->fathers_name ?? '';
        $guardianPhone = $parents->guardians_mobile ?? $parents->fathers_mobile ?? '';
        $guardianPhoto = $parents->guardians_photo ?? $parents->fathers_photo ?? '';

        $dob = '';
        if (!empty($student->date_of_birth)) {
            try {
                $dob = date('Y', strtotime($student->date_of_birth));
            } catch (\Throwable $e) {
                $dob = (string) $student->date_of_birth;
            }
        }

        $gs = generalSetting();
        $schoolName = $gs->school_name ?? optional(app('school'))->school_name ?? '';
        $website = parse_url(config('app.url'), PHP_URL_HOST) ?: 'mmcityschool.com';

        return [
            'student_name' => $student->full_name,
            'admission_no' => $student->admission_no,
            'class' => $classSection,
            'gender' => optional($student->gender)->base_setup_name,
            'student_address' => $student->current_address,
            'dob' => $dob,
            'fan' => $student->national_id_no,
            'blood' => optional($student->bloodGroup)->base_setup_name,
            'father_name' => $parents->fathers_name ?? '',
            'mother_name' => $parents->mothers_name ?? '',
            'phone_number' => $student->mobile ?? '',
            'guardian_name' => $guardianName,
            'guardian_phone' => $guardianPhone,
            'academic_year' => $yearName,
            'student_photo' => $student->student_photo,
            'guardian_photo' => $guardianPhoto,
            'school_logo' => $card->logo ?? $gs->logo ?? '',
            'school_name' => $schoolName,
            'id_title' => 'STUDENT ID',
            'stamp' => $card->stamp_img ?? '',
            'signature' => $card->signature ?? '',
            'website' => $website,
            'profile_url' => url('/frontend-single-student-details/' . $student->id),
        ];
    }
}
