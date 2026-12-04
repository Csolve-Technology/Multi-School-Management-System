<?php

use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelWriter;

if (!function_exists('excelZipExtensionAvailable')) {
    function excelZipExtensionAvailable(): bool
    {
        return class_exists(\ZipArchive::class) || extension_loaded('zip');
    }
}

if (!function_exists('excelReaderTypeFromExtension')) {
    /**
     * Map upload extension to Maatwebsite reader constant.
     *
     * @throws \RuntimeException
     */
    function excelReaderTypeFromExtension(string $extension): string
    {
        $extension = strtolower(ltrim($extension, '.'));

        switch ($extension) {
            case 'csv':
                return ExcelWriter::CSV;
            case 'xls':
                return ExcelWriter::XLS;
            case 'xlsx':
            case 'xlsm':
                if (!excelZipExtensionAvailable()) {
                    throw new \RuntimeException(
                        'XLSX import needs the PHP zip extension (ZipArchive), which is not enabled on this server. ' .
                        'Upload a .csv or .xls file instead, or ask your host to enable the php-zip extension in cPanel → Select PHP Version → Extensions.'
                    );
                }
                return ExcelWriter::XLSX;
            default:
                throw new \RuntimeException('The file must be a file of type: xlsx, csv or xls');
        }
    }
}

if (!function_exists('excelImportUploadedFile')) {
    /**
     * Import an uploaded spreadsheet with the correct reader for every tenant.
     * Avoids hard-coding XLSX (which crashes when ZipArchive is missing).
     *
     * @param  object  $import  Maatwebsite import class instance
     * @param  \Illuminate\Http\UploadedFile|string  $file
     * @return void
     *
     * @throws \RuntimeException|\Throwable
     */
    function excelImportUploadedFile($import, $file): void
    {
        if ($file instanceof UploadedFile) {
            $extension = strtolower((string) $file->getClientOriginalExtension());
            $path = $file->getRealPath() ?: $file->getPathname();
        } else {
            $path = (string) $file;
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        }

        if ($extension === '') {
            throw new \RuntimeException('The file must be a file of type: xlsx, csv or xls');
        }

        $readerType = excelReaderTypeFromExtension($extension);

        try {
            // disk=null → local upload path; never pass reader type as the disk argument
            Excel::import($import, $path, null, $readerType);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if (
                stripos($message, 'ZipArchive') !== false
                || stripos($message, 'zip') !== false
                || !excelZipExtensionAvailable()
            ) {
                throw new \RuntimeException(
                    'Spreadsheet import failed because PHP ZipArchive is unavailable. ' .
                    'Use a .csv or .xls file, or enable the php-zip extension on the server.',
                    0,
                    $e
                );
            }
            throw $e;
        }
    }
}

if (!function_exists('excelImportErrorMessage')) {
    function excelImportErrorMessage(\Throwable $e): string
    {
        $message = trim((string) $e->getMessage());
        if ($e instanceof \RuntimeException && $message !== '') {
            return $message;
        }
        if (stripos($message, 'ZipArchive') !== false || stripos($message, 'Class "ZipArchive"') !== false) {
            return 'Spreadsheet import failed because PHP ZipArchive is unavailable. Use a .csv or .xls file, or enable the php-zip extension on the server.';
        }
        if (stripos($message, 'Unrecognized format') !== false || stripos($message, 'cannot be found') !== false) {
            return 'Invalid spreadsheet format. Please upload a valid .xlsx, .xls, or .csv file using the sample template.';
        }
        if (stripos($message, 'Duplicate entry') !== false) {
            if (preg_match("/Duplicate entry '([^']+)'/", $message, $m)) {
                return "Duplicate value blocked the import: {$m[1]}.";
            }
            return 'A duplicate admission number or email blocked the import.';
        }
        if ($message !== '') {
            return \Illuminate\Support\Str::limit($message, 300);
        }
        return 'Student import failed. Please check the file and try again.';
    }
}

if (!function_exists('parseImportDate')) {
    /**
     * Accept Excel serial numbers or common date strings from CSV/XLS/XLSX.
     * Returns Y-m-d or null when empty/unparseable.
     */
    function parseImportDate($value, ?string $fallback = null): ?string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                // fall through to string parsing
            }
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return $fallback;
        }

        // Excel sometimes exports dates as "44562.0" already cast to string
        if (is_numeric($raw)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable $e) {
                // continue
            }
        }

        $formats = [
            'Y-m-d', 'Y/m/d', 'd-m-Y', 'd/m/Y', 'm/d/Y', 'm-d-Y',
            'd.m.Y', 'Y.m.d', 'd-M-Y', 'd M Y', 'M d, Y',
            'Y-m-d H:i:s', 'd/m/Y H:i', 'm/d/Y H:i:s',
        ];

        foreach ($formats as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $raw);
            if ($dt instanceof \DateTime) {
                $errors = \DateTime::getLastErrors();
                if (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0) {
                    return $dt->format('Y-m-d');
                }
            }
        }

        $timestamp = strtotime($raw);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return $fallback;
    }
}

if (!function_exists('parseImportTime')) {
    /**
     * Accept Excel time serials or time strings. Returns h:i A or null.
     */
    function parseImportTime($value, ?string $fallback = null): ?string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('h:i A');
        }

        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('h:i A');
            } catch (\Throwable $e) {
                // fall through
            }
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return $fallback;
        }

        if (is_numeric($raw)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $raw)->format('h:i A');
            } catch (\Throwable $e) {
                // continue
            }
        }

        $timestamp = strtotime($raw);
        if ($timestamp !== false) {
            return date('h:i A', $timestamp);
        }

        return $fallback;
    }
}
