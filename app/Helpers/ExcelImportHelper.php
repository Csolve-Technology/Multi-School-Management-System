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
        $message = $e->getMessage();
        if ($e instanceof \RuntimeException && (
            stripos($message, 'zip') !== false
            || stripos($message, 'xlsx') !== false
            || stripos($message, 'csv or xls') !== false
        )) {
            return $message;
        }
        if (stripos($message, 'ZipArchive') !== false || stripos($message, 'Class "ZipArchive"') !== false) {
            return 'Spreadsheet import failed because PHP ZipArchive is unavailable. Use a .csv or .xls file, or enable the php-zip extension on the server.';
        }
        return 'Operation Failed';
    }
}
