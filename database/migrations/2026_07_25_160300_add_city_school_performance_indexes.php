<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddCitySchoolPerformanceIndexes extends Migration
{
    public function up()
    {
        $this->addIndexIfMissing('sm_students', 'sm_students_school_active_idx', ['school_id', 'active_status']);
        $this->addIndexIfMissing('sm_staffs', 'sm_staffs_school_active_idx', ['school_id', 'active_status']);
        $this->addIndexIfMissing('sm_classes', 'sm_classes_school_academic_idx', ['school_id', 'academic_id']);
        $this->addIndexIfMissing('sm_sections', 'sm_sections_school_academic_idx', ['school_id', 'academic_id']);
        $this->addIndexIfMissing('sm_student_attendances', 'sm_student_att_school_date_idx', ['school_id', 'attendance_date']);
        $this->addIndexIfMissing('sm_fees_payments', 'sm_fees_payments_school_idx', ['school_id']);
        $this->addIndexIfMissing('users', 'users_school_role_idx', ['school_id', 'role_id']);
    }

    public function down()
    {
        // Indexes are additive; leave in place on rollback to avoid accidental drops on shared hosts.
    }

    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $exists = collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]))->isNotEmpty();
        if ($exists) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }
}
