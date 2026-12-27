<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarksRegisterBulkService
{
    public function download(int $examTypeId, int $classId, ?int $sectionId, int $subjectId)
    {
        $payload = $this->payload($examTypeId, $classId, $sectionId, $subjectId);
        if (!empty($payload['error'])) {
            return $payload;
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Marks');

        $headers = $this->headers($payload);
        foreach ($headers as $index => $header) {
            $sheet->setCellValueByColumnAndRow($index + 1, 1, $header);
        }

        $rowNumber = 2;
        foreach ($payload['students'] as $record) {
            $row = $payload['mark_rows'][$record->id];
            $values = [
                (string) optional($record->studentDetail)->admission_no,
                optional($record->studentDetail)->displayFullName(),
                $this->classSection($record),
            ];
            foreach ($payload['assessment_columns'] as $column) {
                $part = $row['parts'][$column['title']] ?? null;
                $values[] = $part ? $part['mark'] : '';
            }
            $values[] = $row['remarks'] ?? '';

            foreach ($values as $index => $value) {
                $sheet->setCellValueExplicitByColumnAndRow(
                    $index + 1,
                    $rowNumber,
                    (string) $value,
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
            $rowNumber++;
        }

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (range(1, count($headers)) as $columnIndex) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
        }

        $filename = $this->filename($payload);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function import(UploadedFile $file, int $examTypeId, int $classId, ?int $sectionId, int $subjectId): array
    {
        $payload = $this->payload($examTypeId, $classId, $sectionId, $subjectId);
        if (!empty($payload['error'])) {
            return ['errors' => [$payload['error']]];
        }

        try {
            $rows = $this->readRows($file);
        } catch (\Throwable $e) {
            return ['errors' => [$e->getMessage() ?: 'The uploaded file could not be read.']];
        }

        if ($rows === []) {
            return ['errors' => ['The uploaded file is empty.']];
        }

        $headerRow = array_shift($rows);
        if (isset($headerRow[0])) {
            $headerRow[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headerRow[0]);
        }
        $headerMap = $this->headerMap($headerRow, $payload);
        if (!empty($headerMap['errors'])) {
            return ['errors' => $headerMap['errors']];
        }

        $studentsByAdmission = [];
        foreach ($payload['students'] as $record) {
            $admission = $this->normalizeAdmission(optional($record->studentDetail)->admission_no);
            if ($admission !== '') {
                $studentsByAdmission[$admission] = $record;
            }
        }

        $errors = [];
        $seen = [];
        $posted = [];
        $excelRow = 1;

        foreach ($rows as $row) {
            $excelRow++;
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $admission = $this->normalizeAdmission($row[$headerMap['admission']] ?? '');
            if ($admission === '') {
                $errors[] = 'Row ' . $excelRow . ': Admission ID is required.';
                continue;
            }
            if (isset($seen[$admission])) {
                $errors[] = 'Row ' . $excelRow . ': Admission ID ' . $admission . ' is duplicated in the file.';
                continue;
            }
            $seen[$admission] = true;

            $record = $studentsByAdmission[$admission] ?? null;
            if (!$record) {
                $errors[] = 'Row ' . $excelRow . ': Admission ID ' . $admission . ' does not match a student in the selected class and section.';
                continue;
            }

            $expectedName = optional($record->studentDetail)->displayFullName();
            $uploadedName = trim((string) ($row[$headerMap['name']] ?? ''));
            if ($uploadedName !== '' && !$this->sameText($uploadedName, $expectedName)) {
                $errors[] = 'Row ' . $excelRow . ': Student name does not match Admission ID ' . $admission . '.';
            }

            $expectedClass = $this->classSection($record);
            $uploadedClass = trim((string) ($row[$headerMap['class']] ?? ''));
            if ($uploadedClass !== '' && !$this->sameText($uploadedClass, $expectedClass)) {
                $errors[] = 'Row ' . $excelRow . ': Class (Section) does not match Admission ID ' . $admission . '.';
            }

            $markRow = $payload['mark_rows'][$record->id];
            $marks = [];
            $rowHasMark = false;
            foreach ($payload['assessment_columns'] as $column) {
                $part = $markRow['parts'][$column['title']] ?? null;
                $raw = $row[$headerMap['assessments'][$column['title']]] ?? '';
                $raw = is_string($raw) ? trim($raw) : $raw;
                if ($raw === null || $raw === '') {
                    continue;
                }
                $rowHasMark = true;
                if (!$part) {
                    $errors[] = 'Row ' . $excelRow . ': ' . $column['title'] . ' is not set up for this student\'s section.';
                    continue;
                }
                if (!is_numeric($raw)) {
                    $errors[] = 'Row ' . $excelRow . ': ' . $column['title'] . ' must be a number for Admission ID ' . $admission . '.';
                    continue;
                }
                $mark = round((float) $raw, 2);
                if ($mark < 0) {
                    $errors[] = 'Row ' . $excelRow . ': ' . $column['title'] . ' cannot be negative for Admission ID ' . $admission . '.';
                    continue;
                }
                if ($part['exam_mark'] !== null && $part['exam_mark'] !== '' && $mark > (float) $part['exam_mark']) {
                    $errors[] = 'Row ' . $excelRow . ': ' . $column['title'] . ' cannot be higher than ' . $part['exam_mark'] . ' for Admission ID ' . $admission . '.';
                    continue;
                }
                if (empty($markRow['present']) && $mark > 0) {
                    $errors[] = 'Row ' . $excelRow . ': Admission ID ' . $admission . ' is absent, so marks cannot be entered.';
                    continue;
                }
                $marks[$part['setup_id']] = $mark;
            }

            $remarks = array_key_exists('remarks', $headerMap) ? trim((string) ($row[$headerMap['remarks']] ?? '')) : null;
            if (!$rowHasMark && ($remarks === null || $remarks === '')) {
                continue;
            }
            if (!$rowHasMark) {
                foreach ($markRow['parts'] as $part) {
                    $marks[$part['setup_id']] = $part['mark'];
                }
            } else {
                foreach ($markRow['parts'] as $part) {
                    if (!array_key_exists($part['setup_id'], $marks)) {
                        $marks[$part['setup_id']] = 0;
                    }
                }
            }

            $posted[$record->id] = [
                'marks' => $marks,
                'teacher_remarks' => $remarks !== null && $remarks !== '' ? $remarks : ($markRow['remarks'] ?? ''),
            ];
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }
        if ($posted === []) {
            return ['errors' => ['No student marks were found in the uploaded file.']];
        }

        $saved = app(MarksRegisterService::class)->store([
            'exam_id' => $examTypeId,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'subject_id' => $subjectId,
            'markStore' => $posted,
        ]);

        if (!empty($saved['error'])) {
            return ['errors' => [$saved['error']]];
        }

        return [
            'saved' => $saved,
            'count' => count($posted),
        ];
    }

    private function payload(int $examTypeId, int $classId, ?int $sectionId, int $subjectId): array
    {
        if (teacherAccess()) {
            $allowed = app(MarksRegisterService::class)->formOptions()['classes']->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all();
            if (!in_array($classId, $allowed, true)) {
                return ['error' => 'You cannot upload marks for this class.'];
            }
        }

        return app(MarksRegisterService::class)->entryPayload($examTypeId, $classId, $sectionId, $subjectId);
    }

    private function headers(array $payload): array
    {
        $headers = ['Admission ID', 'Student Name', 'Class (Section)'];
        foreach ($payload['assessment_columns'] as $column) {
            $label = $column['title'];
            if (!empty($column['same_mark']) && $column['exam_mark'] !== null) {
                $label .= ' (' . $column['exam_mark'] . ')';
            }
            $headers[] = $label;
        }
        $headers[] = 'Teacher Remarks';

        return $headers;
    }

    private function headerMap(array $headerRow, array $payload): array
    {
        $normalized = [];
        foreach ($headerRow as $index => $header) {
            $key = $this->normalizeHeader($header);
            if ($key === '') {
                continue;
            }
            if (isset($normalized[$key])) {
                return ['errors' => ['The template has a duplicate column: ' . trim((string) $header) . '.']];
            }
            $normalized[$key] = $index;
        }

        $errors = [];
        $admission = $this->findHeader($normalized, ['admission id', 'admission no', 'admission number']);
        $name = $this->findHeader($normalized, ['student name', 'student']);
        $class = $this->findHeader($normalized, ['class section', 'class']);
        if ($admission === null) {
            $errors[] = 'The template must include an Admission ID column.';
        }
        if ($name === null) {
            $errors[] = 'The template must include a Student Name column.';
        }
        if ($class === null) {
            $errors[] = 'The template must include a Class (Section) column.';
        }

        $assessments = [];
        foreach ($payload['assessment_columns'] as $column) {
            $index = $this->findHeader($normalized, [$this->normalizeHeader($column['title'])]);
            if ($index === null) {
                $errors[] = 'The template does not match the selected exam. Missing assessment column: ' . $column['title'] . '.';
            } else {
                $assessments[$column['title']] = $index;
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $map = [
            'admission' => $admission,
            'name' => $name,
            'class' => $class,
            'assessments' => $assessments,
        ];
        $remarks = $this->findHeader($normalized, ['teacher remarks', 'remarks']);
        if ($remarks !== null) {
            $map['remarks'] = $remarks;
        }

        return $map;
    }

    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            throw new \RuntimeException('The file must be a file of type: xlsx, xls, or csv.');
        }
        if (in_array($extension, ['xlsx', 'xlsm'], true) && function_exists('excelZipExtensionAvailable') && !excelZipExtensionAvailable()) {
            throw new \RuntimeException('XLSX upload needs the PHP zip extension. Upload a .csv or .xls file instead.');
        }

        $path = $file->getRealPath() ?: $file->getPathname();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        return array_map(function ($row) {
            return array_map(function ($value) {
                if (is_string($value)) {
                    return trim($value);
                }
                return $value;
            }, $row);
        }, $rows);
    }

    private function filename(array $payload): string
    {
        $parts = [
            'marks',
            $payload['search_info']['exam_name'] ?? 'exam',
            $payload['search_info']['class_name'] ?? 'class',
            $payload['search_info']['section_name'] ?? 'section',
            $payload['search_info']['subject_name'] ?? 'subject',
        ];
        $name = strtolower(implode('-', $parts));
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);

        return trim($name, '-') . '.xlsx';
    }

    private function classSection($record): string
    {
        return trim(optional($record->class)->class_name . ' (' . optional($record->section)->section_name . ')');
    }

    private function normalizeHeader($header): string
    {
        $header = strtolower(trim((string) $header));
        $header = preg_replace('/\([^)]*\)/', '', $header);
        $header = preg_replace('/[^a-z0-9]+/', ' ', $header);

        return trim(preg_replace('/\s+/', ' ', $header));
    }

    private function findHeader(array $normalized, array $aliases): ?int
    {
        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $normalized)) {
                return $normalized[$alias];
            }
        }

        return null;
    }

    private function normalizeAdmission($value): string
    {
        $value = trim((string) $value);
        if ($value !== '' && is_numeric($value) && (float) $value == (int) $value) {
            return (string) (int) $value;
        }

        return $value;
    }

    private function sameText(string $left, string $right): bool
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($left))) === mb_strtolower(preg_replace('/\s+/', ' ', trim($right)));
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
