<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_student_take_online_exams', 'attempt_token')) {
                $table->string('attempt_token', 64)->nullable()->after('student_done');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'attempt_started_at')) {
                $table->timestamp('attempt_started_at')->nullable()->after('attempt_token');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'violation_count')) {
                $table->unsignedSmallInteger('violation_count')->default(0)->after('attempt_started_at');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'security_status')) {
                $table->string('security_status', 20)->default('active')->after('violation_count');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'last_heartbeat_at')) {
                $table->timestamp('last_heartbeat_at')->nullable()->after('security_status');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'leave_started_at')) {
                $table->timestamp('leave_started_at')->nullable()->after('last_heartbeat_at');
            }
            if (!Schema::hasColumn('sm_student_take_online_exams', 'last_violation_at')) {
                $table->timestamp('last_violation_at')->nullable()->after('leave_started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            $columns = [
                'attempt_token',
                'attempt_started_at',
                'violation_count',
                'security_status',
                'last_heartbeat_at',
                'leave_started_at',
                'last_violation_at',
            ];
            $existing = array_values(array_filter($columns, function ($column) {
                return Schema::hasColumn('sm_student_take_online_exams', $column);
            }));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
