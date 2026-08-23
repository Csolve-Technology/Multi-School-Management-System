<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCityExamAndPromotionMetricsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('school_exam_metrics')) {
            Schema::create('school_exam_metrics', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('academic_id');
                $table->unsignedInteger('exam_type_id');
                $table->string('academic_year', 32)->nullable();
                $table->string('academic_title', 191)->nullable();
                $table->string('exam_type_title', 191)->nullable();
                $table->unsignedInteger('students_examined')->default(0);
                $table->unsignedInteger('students_in_classes')->default(0);
                $table->decimal('avg_gpa', 8, 2)->nullable();
                $table->decimal('avg_marks_percent', 8, 2)->nullable();
                $table->decimal('exams_pass_rate', 8, 2)->nullable();
                $table->decimal('exams_fail_rate', 8, 2)->nullable();
                $table->decimal('distinction_rate', 8, 2)->nullable();
                $table->decimal('result_completeness', 8, 2)->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'academic_id', 'exam_type_id'], 'school_exam_metrics_unique');
                $table->index(['academic_year', 'exam_type_title'], 'school_exam_metrics_filter');
            });
        }

        if (!Schema::hasTable('school_promotion_metrics')) {
            Schema::create('school_promotion_metrics', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('academic_id');
                $table->string('academic_year', 32)->nullable();
                $table->string('academic_title', 191)->nullable();
                $table->unsignedInteger('promoted_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->decimal('promotion_rate', 8, 2)->nullable();
                $table->json('by_class')->nullable();
                $table->timestamps();

                $table->unique(['school_id', 'academic_id'], 'school_promotion_metrics_unique');
            });
        }

        if (!Schema::hasTable('city_exam_top_performers')) {
            Schema::create('city_exam_top_performers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('academic_id');
                $table->unsignedInteger('exam_type_id');
                $table->unsignedInteger('class_id')->nullable();
                $table->unsignedInteger('section_id')->nullable();
                $table->string('class_name', 191)->nullable();
                $table->string('section_name', 191)->nullable();
                $table->unsignedInteger('student_id')->nullable();
                $table->string('student_name', 191)->nullable();
                $table->string('admission_no', 64)->nullable();
                $table->unsignedInteger('position')->nullable();
                $table->decimal('gpa', 8, 2)->nullable();
                $table->decimal('total_mark', 10, 2)->nullable();
                $table->timestamps();

                $table->index(['school_id', 'academic_id', 'exam_type_id'], 'city_top_performers_exam');
                $table->index(['exam_type_id', 'gpa'], 'city_top_performers_gpa');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('city_exam_top_performers');
        Schema::dropIfExists('school_promotion_metrics');
        Schema::dropIfExists('school_exam_metrics');
    }
}
