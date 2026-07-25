<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSchoolDailyMetricsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('school_daily_metrics')) {
            Schema::create('school_daily_metrics', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->date('metric_date');
                $table->unsignedInteger('students_total')->default(0);
                $table->unsignedInteger('students_active')->default(0);
                $table->unsignedInteger('staff_total')->default(0);
                $table->unsignedInteger('attendance_present')->default(0);
                $table->unsignedInteger('attendance_total')->default(0);
                $table->decimal('fees_collected', 14, 2)->default(0);
                $table->decimal('fees_due', 14, 2)->default(0);
                $table->decimal('exams_pass_rate', 5, 2)->nullable();
                $table->unsignedInteger('classes_total')->default(0);
                $table->timestamps();

                $table->unique(['school_id', 'metric_date'], 'school_daily_metrics_unique');
                $table->index(['metric_date', 'school_id']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('school_daily_metrics');
    }
}
