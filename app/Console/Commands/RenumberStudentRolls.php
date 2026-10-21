<?php

namespace App\Console\Commands;

use App\Services\StudentRollNumberService;
use Illuminate\Console\Command;

class RenumberStudentRolls extends Command
{
    protected $signature = 'students:renumber-rolls {--school= : Limit to a school_id}';

    protected $description = 'Assign sequential alphabetical roll numbers (1..N) per class-section';

    public function handle(): int
    {
        $schoolId = $this->option('school') !== null ? (int) $this->option('school') : null;

        $this->info('Renumbering student rolls' . ($schoolId ? " for school {$schoolId}" : ' for all schools') . '...');

        $groups = StudentRollNumberService::renumberAll($schoolId);

        $this->info("Done. Updated {$groups} class-section group(s).");

        return self::SUCCESS;
    }
}
