<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOnlineExamPerformanceIndexes extends Migration
{
    public function up()
    {
        $this->addIndex('student_records', ['school_id', 'academic_id', 'class_id', 'section_id', 'is_promote', 'active_status'], 'student_records_exam_roster_idx');
        $this->addIndex('sm_online_exams', ['school_id', 'academic_id', 'status', 'id'], 'sm_online_exams_school_year_status_idx');
        $this->addIndex('sm_online_exam_question_assigns', ['online_exam_id', 'school_id', 'academic_id'], 'online_exam_assigns_exam_school_idx');
        $this->addIndex('sm_student_take_online_exams', ['online_exam_id', 'student_id'], 'take_online_exam_exam_student_idx');
        $this->addIndex('online_exam_student_answer_markings', ['online_exam_id', 'student_id', 'question_id'], 'online_exam_markings_exam_student_q_idx');
        $this->addIndex('sm_question_banks', ['school_id', 'academic_id', 'class_id', 'section_id'], 'question_banks_exam_lookup_idx');
        $this->addIndex('sm_notifications', ['user_id', 'role_id', 'is_read'], 'sm_notifications_user_role_read_idx');
    }

    public function down()
    {
        $this->dropIndex('student_records', 'student_records_exam_roster_idx');
        $this->dropIndex('sm_online_exams', 'sm_online_exams_school_year_status_idx');
        $this->dropIndex('sm_online_exam_question_assigns', 'online_exam_assigns_exam_school_idx');
        $this->dropIndex('sm_student_take_online_exams', 'take_online_exam_exam_student_idx');
        $this->dropIndex('online_exam_student_answer_markings', 'online_exam_markings_exam_student_q_idx');
        $this->dropIndex('sm_question_banks', 'question_banks_exam_lookup_idx');
        $this->dropIndex('sm_notifications', 'sm_notifications_user_role_read_idx');
    }

    private function addIndex(string $table, array $columns, string $name): void
    {
        if (!Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }
        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndex(string $table, string $name): void
    {
        if (!Schema::hasTable($table) || !$this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name) {
            $blueprint->dropIndex($name);
        });
    }

    private function indexExists(string $table, string $name): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $result = $connection->select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $name]
        );

        return $result !== [];
    }
}
