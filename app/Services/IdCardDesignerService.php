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

    /**
     * All designer fields. `db` maps to existing sm_student_id_cards columns when present.
     */
    public static function fieldCatalog(): array
    {
        return [
            'school_logo' => ['label' => 'School Logo', 'side' => 'front', 'type' => 'image', 'group' => 'branding'],
            'school_name' => ['label' => 'School Name', 'side' => 'front', 'type' => 'text', 'group' => 'branding'],
            'id_title' => ['label' => 'ID Title', 'side' => 'front', 'type' => 'text', 'group' => 'branding'],
            'student_photo' => ['label' => 'Student Photo', 'side' => 'front', 'type' => 'image', 'group' => 'media'],
            'student_name' => ['label' => 'Student Name', 'side' => 'front', 'type' => 'field', 'db' => 'student_name', 'group' => 'student'],
            'admission_no' => ['label' => 'Admission No', 'side' => 'front', 'type' => 'field', 'db' => 'admission_no', 'group' => 'student'],
            'class' => ['label' => 'Grade and Section', 'side' => 'front', 'type' => 'field', 'db' => 'class', 'group' => 'student'],
            'gender' => ['label' => 'Gender', 'side' => 'front', 'type' => 'field', 'db' => 'gender', 'group' => 'student'],
            'student_address' => ['label' => 'Address', 'side' => 'front', 'type' => 'field', 'db' => 'student_address', 'group' => 'student'],
            'dob' => ['label' => 'Birth Year / DOB', 'side' => 'front', 'type' => 'field', 'db' => 'dob', 'group' => 'student'],
            'fan' => ['label' => 'FAN (National ID)', 'side' => 'front', 'type' => 'field', 'db' => 'fan', 'group' => 'student'],
            'blood' => ['label' => 'Blood Group', 'side' => 'front', 'type' => 'field', 'db' => 'blood', 'group' => 'student'],
            'father_name' => ['label' => 'Father Name', 'side' => 'front', 'type' => 'field', 'db' => 'father_name', 'group' => 'family'],
            'mother_name' => ['label' => 'Mother Name', 'side' => 'front', 'type' => 'field', 'db' => 'mother_name', 'group' => 'family'],
            'phone_number' => ['label' => 'Phone Number', 'side' => 'front', 'type' => 'field', 'db' => 'phone_number', 'group' => 'family'],
            'guardian_name' => ['label' => 'Guardian Name', 'side' => 'back', 'type' => 'field', 'db' => 'guardian_name', 'group' => 'guardian'],
            'guardian_phone' => ['label' => 'Guardian Phone', 'side' => 'back', 'type' => 'field', 'db' => 'guardian_phone', 'group' => 'guardian'],
            'academic_year' => ['label' => 'Academic Year', 'side' => 'back', 'type' => 'field', 'db' => 'academic_year', 'group' => 'guardian'],
            'guardian_photo' => ['label' => 'Guardian Photo', 'side' => 'back', 'type' => 'image', 'group' => 'media'],
            'stamp' => ['label' => 'Official Stamp', 'side' => 'back', 'type' => 'image', 'group' => 'branding'],
            'signature' => ['label' => 'Signature', 'side' => 'back', 'type' => 'image', 'group' => 'branding'],
            'qr_code' => ['label' => 'QR Code', 'side' => 'back', 'type' => 'qr', 'db' => 'qr_code', 'group' => 'media'],
            'website' => ['label' => 'Website', 'side' => 'back', 'type' => 'text', 'group' => 'branding'],
        ];
    }

    /** DB columns on sm_student_id_cards used as On/Off field flags. */
    public static function dbBackedFields(): array
    {
        $cols = [];
        foreach (self::fieldCatalog() as $meta) {
            if (!empty($meta['db'])) {
                $cols[] = $meta['db'];
            }
        }
        return array_values(array_unique($cols));
    }

    public static function defaultElement(string $id): ?array
    {
        $catalog = self::fieldCatalog();
        if (!isset($catalog[$id])) {
            return null;
        }
        $meta = $catalog[$id];
        $defaults = [
            'school_logo' => ['x' => 3, 'y' => 2, 'w' => 11, 'h' => 11],
            'school_name' => ['x' => 16, 'y' => 2, 'w' => 55, 'h' => 8, 'fontSize' => 8, 'align' => 'center'],
            'id_title' => ['x' => 30, 'y' => 10, 'w' => 30, 'h' => 4, 'fontSize' => 8, 'align' => 'center'],
            'student_photo' => ['x' => 4, 'y' => 16, 'w' => 18, 'h' => 18, 'style' => 'round'],
            'student_name' => ['x' => 25, 'y' => 16, 'w' => 55, 'h' => 5, 'fontSize' => 8],
            'admission_no' => ['x' => 25, 'y' => 21, 'w' => 55, 'h' => 5, 'fontSize' => 7],
            'class' => ['x' => 25, 'y' => 26, 'w' => 55, 'h' => 5, 'fontSize' => 7],
            'gender' => ['x' => 25, 'y' => 31, 'w' => 28, 'h' => 5, 'fontSize' => 7],
            'blood' => ['x' => 54, 'y' => 31, 'w' => 28, 'h' => 5, 'fontSize' => 7],
            'student_address' => ['x' => 25, 'y' => 36, 'w' => 55, 'h' => 5, 'fontSize' => 7],
            'dob' => ['x' => 25, 'y' => 41, 'w' => 28, 'h' => 5, 'fontSize' => 7],
            'fan' => ['x' => 54, 'y' => 41, 'w' => 28, 'h' => 5, 'fontSize' => 7],
            'father_name' => ['x' => 25, 'y' => 46, 'w' => 28, 'h' => 5, 'fontSize' => 6],
            'mother_name' => ['x' => 54, 'y' => 46, 'w' => 28, 'h' => 5, 'fontSize' => 6],
            'phone_number' => ['x' => 4, 'y' => 46, 'w' => 20, 'h' => 5, 'fontSize' => 6],
            'guardian_name' => ['x' => 5, 'y' => 6, 'w' => 50, 'h' => 5, 'fontSize' => 8],
            'guardian_phone' => ['x' => 5, 'y' => 12, 'w' => 50, 'h' => 5, 'fontSize' => 8],
            'academic_year' => ['x' => 5, 'y' => 18, 'w' => 50, 'h' => 5, 'fontSize' => 8],
            'guardian_photo' => ['x' => 58, 'y' => 4, 'w' => 18, 'h' => 18, 'style' => 'round'],
            'stamp' => ['x' => 8, 'y' => 28, 'w' => 16, 'h' => 16],
            'signature' => ['x' => 28, 'y' => 34, 'w' => 22, 'h' => 10],
            'qr_code' => ['x' => 58, 'y' => 26, 'w' => 20, 'h' => 20],
            'website' => ['x' => 48, 'y' => 48, 'w' => 34, 'h' => 4, 'fontSize' => 7, 'align' => 'right'],
        ];

        $pos = $defaults[$id] ?? ['x' => 5, 'y' => 5, 'w' => 30, 'h' => 5, 'fontSize' => 7];
        $el = array_merge([
            'id' => $id,
            'type' => $meta['type'] ?? 'field',
            'visible' => true,
        ], $pos);

        if (($meta['type'] ?? 'field') === 'field') {
            $el['field'] = $id;
            $el['label'] = $meta['label'];
        }

        return $el;
    }

    public static function defaultLayout(): array
    {
        $w = config('id_card.card_defaults.width_mm', 86);
        $h = config('id_card.card_defaults.height_mm', 54);
        $layout = [
            'card' => ['width_mm' => $w, 'height_mm' => $h],
            'front' => [],
            'back' => [],
        ];

        foreach (self::fieldCatalog() as $id => $meta) {
            $el = self::defaultElement($id);
            if (!$el) {
                continue;
            }
            $side = $meta['side'] ?? 'front';
            $layout[$side][] = $el;
        }

        return $layout;
    }

    public static function layoutFor(SmStudentIdCard $card): array
    {
        $layout = self::defaultLayout();
        if (!empty($card->layout_json)) {
            $decoded = json_decode($card->layout_json, true);
            if (is_array($decoded) && isset($decoded['front'], $decoded['back'])) {
                $layout = self::mergeMissingElements($decoded);
            }
        }

        return self::applyCardFlagsToLayout($layout, $card);
    }

    /** Ensure saved layouts gain newly added catalog elements without wiping positions. */
    public static function mergeMissingElements(array $layout): array
    {
        $layout['front'] = $layout['front'] ?? [];
        $layout['back'] = $layout['back'] ?? [];
        $existing = [];
        foreach (['front', 'back'] as $side) {
            foreach ($layout[$side] as $el) {
                if (!empty($el['id'])) {
                    $existing[$el['id']] = true;
                }
            }
        }

        foreach (self::fieldCatalog() as $id => $meta) {
            if (isset($existing[$id])) {
                continue;
            }
            $el = self::defaultElement($id);
            if (!$el) {
                continue;
            }
            $side = $meta['side'] ?? 'front';
            $el['visible'] = false;
            $layout[$side][] = $el;
        }

        if (empty($layout['card'])) {
            $layout['card'] = [
                'width_mm' => config('id_card.card_defaults.width_mm', 86),
                'height_mm' => config('id_card.card_defaults.height_mm', 54),
            ];
        }

        return $layout;
    }

    /** Sync layout element visibility from sm_student_id_cards On/Off columns. */
    public static function applyCardFlagsToLayout(array $layout, SmStudentIdCard $card): array
    {
        $catalog = self::fieldCatalog();
        foreach (['front', 'back'] as $side) {
            foreach ($layout[$side] as &$el) {
                $id = $el['id'] ?? '';
                $dbCol = $catalog[$id]['db'] ?? null;
                if (!$dbCol || !isset($card->{$dbCol})) {
                    continue;
                }
                $el['visible'] = (string) $card->{$dbCol} !== '0';
            }
            unset($el);
        }
        return $layout;
    }

    /** Apply posted On/Off flags onto layout visibility before save. */
    public static function applyRequestFlagsToLayout(array $layout, $request): array
    {
        $catalog = self::fieldCatalog();
        $fieldVis = $request->input('field_vis', []);
        if (!is_array($fieldVis)) {
            $fieldVis = [];
        }

        $flags = [];
        foreach ($catalog as $id => $meta) {
            if (!empty($meta['db'])) {
                $key = $meta['db'];
                if ($request->exists($key)) {
                    $raw = $request->input($key);
                    if (is_array($raw)) {
                        $raw = end($raw);
                    }
                    $flags[$id] = (string) $raw === '1' || $raw === 1 || $raw === true;
                }
                continue;
            }

            if (array_key_exists($id, $fieldVis)) {
                $raw = $fieldVis[$id];
                if (is_array($raw)) {
                    $raw = end($raw);
                }
                $flags[$id] = (string) $raw === '1' || $raw === 1 || $raw === true;
            }
        }

        foreach (['front', 'back'] as $side) {
            foreach ($layout[$side] as &$el) {
                $id = $el['id'] ?? '';
                if (array_key_exists($id, $flags)) {
                    $el['visible'] = $flags[$id];
                }
            }
            unset($el);
        }

        return $layout;
    }

    public static function isFieldEnabled(SmStudentIdCard $card, string $fieldId, bool $default = true): bool
    {
        $catalog = self::fieldCatalog();
        $dbCol = $catalog[$fieldId]['db'] ?? null;
        if ($dbCol && isset($card->{$dbCol})) {
            return (string) $card->{$dbCol} !== '0';
        }

        $layout = self::layoutFor($card);
        foreach (['front', 'back'] as $side) {
            foreach ($layout[$side] as $el) {
                if (($el['id'] ?? '') === $fieldId) {
                    return ($el['visible'] ?? true) !== false;
                }
            }
        }

        return $default;
    }

    /**
     * Resolve the active student (role_id=2) ID card template for a school.
     * Prefers designer_mode cards, then newest active template.
     */
    public static function resolveStudentCard(?int $schoolId = null): ?SmStudentIdCard
    {
        $schoolId = $schoolId ?: (Auth::check() ? (int) Auth::user()->school_id : (int) optional(app('school'))->id);
        if (!$schoolId) {
            return null;
        }

        // Prefer student-role templates without loading the full table.
        $studentCard = SmStudentIdCard::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->where(function ($q) {
                $q->where('role_id', 'like', '%"2"%')
                    ->orWhere('role_id', 'like', '%[2]%')
                    ->orWhere('role_id', 'like', '%2%');
            })
            ->orderByDesc('designer_mode')
            ->orderByDesc('id')
            ->first();

        if ($studentCard) {
            return $studentCard;
        }

        return SmStudentIdCard::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('active_status', 1)
            ->orderByDesc('designer_mode')
            ->orderByDesc('id')
            ->first();
    }

    public static function resolveStudentValues(SmStudent $student, ?SmStudentIdCard $card = null): array
    {
        $record = $student->studentRecord
            ?? $student->studentRecords()->where('academic_id', getAcademicId())->where('active_status', 1)->first()
            ?? $student->studentRecords()->first();

        $classSection = '';
        if ($record && $record->class) {
            $className = trim((string) $record->class->class_name);
            $sectionName = trim((string) (optional($record->section)->section_name ?? ''));
            $classSection = trim($className . ($sectionName !== '' ? ' ' . $sectionName : ''));
        }

        $yearName = '';
        $yearId = $record->academic_id ?? getAcademicId();
        if ($yearId) {
            $year = SmAcademicYear::withoutGlobalScopes()->find($yearId);
            $yearName = $year->year ?? $year->title ?? '';
        }

        $parents = $student->parents;
        $pick = static function (...$candidates) {
            foreach ($candidates as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    return trim((string) $value);
                }
            }
            return '';
        };
        $guardianName = $parents
            ? $pick($parents->guardians_name, $parents->fathers_name, $parents->mothers_name)
            : '';
        $guardianPhone = $parents
            ? $pick($parents->guardians_mobile, $parents->fathers_mobile, $parents->mothers_mobile, $student->mobile)
            : (string) ($student->mobile ?? '');
        $guardianPhoto = $parents
            ? $pick($parents->guardians_photo, $parents->fathers_photo, $parents->mothers_photo)
            : '';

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
            'father_name' => $parents ? ($parents->fathers_name ?? '') : '',
            'mother_name' => $parents ? ($parents->mothers_name ?? '') : '',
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

    /**
     * For student-view previews, prefer layout_json visibility when present so
     * designer positions/toggles win; still honor DB flags when no layout saved.
     */
    public static function layoutForPreview(SmStudentIdCard $card): array
    {
        if (!empty($card->layout_json)) {
            $decoded = json_decode($card->layout_json, true);
            if (is_array($decoded) && isset($decoded['front'], $decoded['back'])) {
                $layout = self::mergeMissingElements($decoded);
                // Keep element visible flags from layout_json; only force DB-backed OFF when column is 0.
                return self::applyCardFlagsToLayout($layout, $card);
            }
        }
        return self::layoutFor($card);
    }
}
