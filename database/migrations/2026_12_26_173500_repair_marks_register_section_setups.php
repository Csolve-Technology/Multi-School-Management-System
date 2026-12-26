<?php

use App\Services\MarksRegisterService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RepairMarksRegisterSectionSetups extends Migration
{
    public function up()
    {
        app(MarksRegisterService::class)->repairMismatchedMarks();

        if (Schema::hasTable('sm_mark_stores') && !$this->indexExists('sm_mark_stores', 'sm_mark_stores_record_exam_setup_idx')) {
            Schema::table('sm_mark_stores', function (Blueprint $table) {
                $table->index(['student_record_id', 'exam_term_id', 'subject_id', 'exam_setup_id'], 'sm_mark_stores_record_exam_setup_idx');
            });
        }

        if (Schema::hasTable('sm_exam_setups') && !$this->indexExists('sm_exam_setups', 'sm_exam_setups_register_lookup_idx')) {
            Schema::table('sm_exam_setups', function (Blueprint $table) {
                $table->index(['school_id', 'academic_id', 'class_id', 'section_id', 'subject_id', 'exam_term_id'], 'sm_exam_setups_register_lookup_idx');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('sm_mark_stores') && $this->indexExists('sm_mark_stores', 'sm_mark_stores_record_exam_setup_idx')) {
            Schema::table('sm_mark_stores', function (Blueprint $table) {
                $table->dropIndex('sm_mark_stores_record_exam_setup_idx');
            });
        }
        if (Schema::hasTable('sm_exam_setups') && $this->indexExists('sm_exam_setups', 'sm_exam_setups_register_lookup_idx')) {
            Schema::table('sm_exam_setups', function (Blueprint $table) {
                $table->dropIndex('sm_exam_setups_register_lookup_idx');
            });
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        $indexes = Schema::getConnection()->select('SHOW INDEX FROM ' . $table . ' WHERE Key_name = ?', [$name]);

        return count($indexes) > 0;
    }
}
