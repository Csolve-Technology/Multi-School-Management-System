<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sm_online_exam_violations')) {
            return;
        }

        Schema::create('sm_online_exam_violations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('online_exam_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('record_id')->nullable();
            $table->unsignedInteger('take_online_exam_id')->nullable();
            $table->string('attempt_token', 64)->nullable();
            $table->string('event_type', 40);
            $table->unsignedSmallInteger('warning_number')->default(0);
            $table->string('details', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('academic_id')->nullable();
            $table->unsignedInteger('un_academic_id')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'academic_id', 'online_exam_id'], 'online_exam_violations_school_exam_index');
            $table->index(['online_exam_id', 'student_id'], 'online_exam_violations_exam_student_index');
            $table->index('take_online_exam_id', 'online_exam_violations_take_index');

            $table->foreign('online_exam_id', 'online_exam_violations_exam_fk')
                ->references('id')->on('sm_online_exams')->onDelete('cascade');
            $table->foreign('student_id', 'online_exam_violations_student_fk')
                ->references('id')->on('sm_students')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sm_online_exam_violations');
    }
};
