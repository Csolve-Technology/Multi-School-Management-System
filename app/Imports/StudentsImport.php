<?php

namespace App\Imports;

use App\StudentBulkTemporary;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;

class StudentsImport implements ToModel, WithStartRow, WithHeadingRow, WithBatchInserts, WithChunkReading
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $admission = trim((string) gv($row, 'admission_number', ''));
        $firstName = trim((string) gv($row, 'first_name', ''));

        // Skip completely empty spreadsheet rows
        if ($admission === '' && $firstName === '') {
            return null;
        }

        $dob = parseImportDate(gv($row, 'date_of_birth'));
        $admission_date = parseImportDate(gv($row, 'admission_date'), date('Y-m-d'));

        return new StudentBulkTemporary([
            'admission_number' => $admission !== '' ? $admission : null,
            'roll_no' => $this->asString(gv($row, 'roll_no')),
            'first_name' => $firstName !== '' ? $firstName : null,
            'middle_name' => gv($row, 'middle_name'),
            'last_name' => gv($row, 'last_name'),
            'date_of_birth' => $dob,
            'religion' => gv($row, 'religion'),
            'gender' => gv($row, 'gender'),
            'caste' => gv($row, 'caste'),
            'mobile' => $this->asString(gv($row, 'mobile')),
            'email' => gv($row, 'email'),
            'admission_date' => $admission_date,
            'blood_group' => gv($row, 'blood_group'),
            'height' => gv($row, 'height'),
            'weight' => gv($row, 'weight'),
            'father_name' => gv($row, 'father_name'),
            'father_phone' => $this->asString(gv($row, 'father_phone')),
            'father_occupation' => gv($row, 'father_occupation'),
            'mother_name' => gv($row, 'mother_name'),
            'mother_phone' => $this->asString(gv($row, 'mother_phone')),
            'mother_occupation' => gv($row, 'mother_occupation'),
            'guardian_name' => gv($row, 'guardian_name'),
            'guardian_relation' => gv($row, 'guardian_relation'),
            'guardian_email' => gv($row, 'guardian_email'),
            'guardian_phone' => $this->asString(gv($row, 'guardian_phone')),
            'guardian_occupation' => gv($row, 'guardian_occupation'),
            'guardian_address' => gv($row, 'guardian_address'),
            'current_address' => gv($row, 'current_address'),
            'permanent_address' => gv($row, 'permanent_address'),
            'bank_account_no' => $this->asString(gv($row, 'bank_account_no')),
            'bank_name' => gv($row, 'bank_name'),
            'national_identification_no' => $this->asString(gv($row, 'national_identification_no')),
            'local_identification_no' => $this->asString(gv($row, 'local_identification_no')),
            'previous_school_details' => $this->asString(gv($row, 'previous_school_details')),
            'note' => gv($row, 'note'),
            'user_id' => Auth::user()->id,
        ]);
    }

    public function startRow(): int
    {
        return 2;
    }

    public function headingRow(): int
    {
        return 1;
    }

    public function batchSize(): int
    {
        return 100;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    private function asString($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (string) $value;
    }
}
