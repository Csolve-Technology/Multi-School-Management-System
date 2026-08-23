<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhase1aColumnsToSchoolDailyMetricsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('school_daily_metrics')) {
            return;
        }

        Schema::table('school_daily_metrics', function (Blueprint $table) {
            if (!Schema::hasColumn('school_daily_metrics', 'students_male')) {
                $table->unsignedInteger('students_male')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'students_female')) {
                $table->unsignedInteger('students_female')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'parents_total')) {
                $table->unsignedInteger('parents_total')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'teachers_total')) {
                $table->unsignedInteger('teachers_total')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'sections_total')) {
                $table->unsignedInteger('sections_total')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'attendance_7d_present')) {
                $table->unsignedInteger('attendance_7d_present')->default(0);
            }
            if (!Schema::hasColumn('school_daily_metrics', 'attendance_7d_total')) {
                $table->unsignedInteger('attendance_7d_total')->default(0);
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('school_daily_metrics')) {
            return;
        }

        Schema::table('school_daily_metrics', function (Blueprint $table) {
            $drop = [];
            foreach ([
                'students_male',
                'students_female',
                'parents_total',
                'teachers_total',
                'sections_total',
                'attendance_7d_present',
                'attendance_7d_total',
            ] as $column) {
                if (Schema::hasColumn('school_daily_metrics', $column)) {
                    $drop[] = $column;
                }
            }
            if ($drop) {
                $table->dropColumn($drop);
            }
        });
    }
}
