<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_online_exams', 'zone_online_exam_id')) {
                $table->unsignedBigInteger('zone_online_exam_id')->nullable()->after('city_online_exam_id');
            }
        });

        if (!Schema::hasTable('zone_online_exams')) {
            Schema::create('zone_online_exams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('zone_exam_id')->unique();
                $table->unsignedInteger('version')->default(1);
                $table->string('title');
                $table->tinyInteger('status')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('zone_online_exam_targets')) {
            Schema::create('zone_online_exam_targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('zone_online_exam_id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('class_id');
                $table->unsignedInteger('subject_id');
                $table->text('section_ids')->nullable();
                $table->unsignedInteger('online_exam_id')->nullable();
                $table->unsignedInteger('academic_id')->nullable();
                $table->timestamps();
                $table->unique(['zone_online_exam_id', 'school_id'], 'zone_exam_school_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_online_exam_targets');
        Schema::dropIfExists('zone_online_exams');
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (Schema::hasColumn('sm_online_exams', 'zone_online_exam_id')) {
                $table->dropColumn('zone_online_exam_id');
            }
        });
    }
};
