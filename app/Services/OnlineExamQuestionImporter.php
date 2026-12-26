<?php

namespace App\Services;

use App\SmOnlineExam;
use App\SmQuestionGroup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class OnlineExamQuestionImporter
{
    private const TYPES = [
        'MCQ' => 'M',
        'MULTIPLE_CHOICE' => 'M',
        'M' => 'M',
        'TRUE_FALSE' => 'T',
        'TRUEFALSE' => 'T',
        'T' => 'T',
        'SHORT_ANSWER' => 'F',
        'SHORTANSWER' => 'F',
        'FILL_IN_THE_BLANKS' => 'F',
        'F' => 'F',
        'ESSAY' => 'F',
    ];

    public function import(SmOnlineExam $exam, UploadedFile $file, int $groupId): array
    {
        $rows = $this->rows($file);
        if ($rows === []) {
            return ['imported' => 0, 'errors' => ['The file does not contain any question rows.']];
        }

        $prepared = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            if ($this->emptyRow($row)) {
                continue;
            }
            try {
                $prepared[] = $this->mapRow($row, $line);
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($prepared === [] && $errors === []) {
            return ['imported' => 0, 'errors' => ['The file does not contain any question rows.']];
        }
        if ($errors !== []) {
            return ['imported' => 0, 'errors' => $errors];
        }

        $group = SmQuestionGroup::withoutGlobalScopes()
            ->where('id', $groupId)
            ->where('school_id', $exam->school_id)
            ->first();
        if (!$group) {
            return ['imported' => 0, 'errors' => ['Select an existing exam group.']];
        }

        $sectionId = $exam->sectionIds()[0] ?? $exam->section_id;
        $imported = 0;

        DB::transaction(function () use ($exam, $prepared, $groupId, $sectionId, &$imported) {
            $now = now();
            $schoolId = (int) ($exam->school_id ?: Auth::user()->school_id);
            $academicId = (int) ($exam->academic_id ?: getAcademicId());
            $optionRows = [];
            $assignRows = [];

            foreach ($prepared as $question) {
                $bankId = DB::table('sm_question_banks')->insertGetId([
                    'type' => $question['type'],
                    'q_group_id' => $groupId,
                    'class_id' => $exam->class_id,
                    'section_id' => $sectionId,
                    'marks' => $question['marks'],
                    'question' => $question['question'],
                    'trueFalse' => $question['trueFalse'],
                    'suitable_words' => $question['suitable_words'],
                    'number_of_option' => $question['number_of_option'],
                    'active_status' => 1,
                    'school_id' => $schoolId,
                    'academic_id' => $academicId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($question['options'] as $option) {
                    $optionRows[] = [
                        'question_bank_id' => $bankId,
                        'title' => $option['title'],
                        'status' => $option['correct'] ? 1 : 0,
                        'school_id' => $schoolId,
                        'academic_id' => $academicId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $assignRows[] = [
                    'online_exam_id' => $exam->id,
                    'question_bank_id' => $bankId,
                    'school_id' => $schoolId,
                    'academic_id' => $academicId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $imported++;
            }

            foreach (array_chunk($optionRows, 250) as $chunk) {
                DB::table('sm_question_bank_mu_options')->insert($chunk);
            }
            foreach (array_chunk($assignRows, 250) as $chunk) {
                DB::table('sm_online_exam_question_assigns')->insert($chunk);
            }
        });

        return ['imported' => $imported, 'errors' => []];
    }

    private function rows(UploadedFile $file): array
    {
        $sheets = Excel::toArray(new class implements \Maatwebsite\Excel\Concerns\ToArray {
            public function array(array $array)
            {
            }
        }, $file);
        $sheet = $sheets[0] ?? [];
        if ($sheet === []) {
            return [];
        }
        $header = array_map(fn ($value) => $this->header((string) $value), array_shift($sheet));
        $rows = [];
        foreach ($sheet as $raw) {
            $row = [];
            foreach ($header as $index => $key) {
                if ($key !== '') {
                    $row[$key] = array_key_exists($index, $raw) ? $this->cell($raw[$index]) : '';
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private function cell($value): string
    {
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        return trim((string) $value);
    }

    private function header(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
        $value = strtolower(trim($value));
        $value = str_replace([' ', '-'], '_', $value);
        return preg_replace('/_+/', '_', $value) ?? '';
    }

    private function emptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function mapRow(array $row, int $line): array
    {
        $label = $row['question_no'] ?? (string) $line;
        $typeKey = strtoupper(str_replace([' ', '-'], '_', $row['question_type'] ?? ''));
        $type = self::TYPES[$typeKey] ?? null;
        $text = trim($row['question_text'] ?? '');
        $marks = $row['marks'] ?? '';

        if ($type === null) {
            throw new \InvalidArgumentException("Row {$label}: Question_Type must be MCQ, TRUE_FALSE, SHORT_ANSWER, or ESSAY.");
        }
        if ($text === '') {
            throw new \InvalidArgumentException("Row {$label}: Question_Text is required.");
        }
        if ($marks === '' || !is_numeric($marks) || (float) $marks <= 0 || (float) $marks != (int) $marks) {
            throw new \InvalidArgumentException("Row {$label}: Marks must be a whole number greater than zero.");
        }

        $mapped = [
            'type' => $type,
            'question' => $text,
            'marks' => (int) $marks,
            'trueFalse' => null,
            'suitable_words' => null,
            'number_of_option' => null,
            'options' => [],
        ];

        if ($type === 'M') {
            $options = [];
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                $value = trim($row['option_' . $letter] ?? '');
                if ($value !== '') {
                    $options[strtoupper($letter)] = $value;
                }
            }
            if (count($options) < 2) {
                throw new \InvalidArgumentException("Row {$label}: MCQ questions need at least two options.");
            }
            $correct = $this->correctOption($row['correct_answer'] ?? '', $options);
            if ($correct === null) {
                throw new \InvalidArgumentException("Row {$label}: Correct_Answer must match an option letter or option text.");
            }
            $mapped['number_of_option'] = (string) count($options);
            foreach ($options as $letter => $title) {
                $mapped['options'][] = ['title' => $title, 'correct' => $letter === $correct];
            }
        } elseif ($type === 'T') {
            $mapped['trueFalse'] = $this->trueFalse($row, $label);
        } else {
            $answer = trim($row['correct_answer'] ?? '');
            if ($typeKey !== 'ESSAY' && $answer === '') {
                throw new \InvalidArgumentException("Row {$label}: Correct_Answer is required for short-answer questions.");
            }
            $mapped['suitable_words'] = $answer;
        }

        return $mapped;
    }

    private function correctOption(string $answer, array $options): ?string
    {
        $answer = trim($answer);
        if ($answer === '') {
            return null;
        }
        $letter = strtoupper($answer);
        if (isset($options[$letter])) {
            return $letter;
        }
        foreach ($options as $key => $title) {
            if (strcasecmp($title, $answer) === 0) {
                return $key;
            }
        }
        return null;
    }

    private function trueFalse(array $row, string $label): string
    {
        $answer = strtoupper(trim($row['correct_answer'] ?? ''));
        $optionA = strtoupper(trim($row['option_a'] ?? ''));
        $optionB = strtoupper(trim($row['option_b'] ?? ''));
        if (in_array($answer, ['T', 'TRUE', 'YES'], true)) {
            return 'T';
        }
        if (in_array($answer, ['F', 'FALSE', 'NO'], true)) {
            return 'F';
        }
        if ($answer === 'A' && in_array($optionA, ['TRUE', 'T', ''], true)) {
            return 'T';
        }
        if ($answer === 'B' && in_array($optionB, ['FALSE', 'F', ''], true)) {
            return 'F';
        }
        if ($answer === 'A' && in_array($optionA, ['FALSE', 'F'], true)) {
            return 'F';
        }
        if ($answer === 'B' && in_array($optionB, ['TRUE', 'T'], true)) {
            return 'T';
        }
        throw new \InvalidArgumentException("Row {$label}: Correct_Answer must be True, False, A, or B.");
    }

}
