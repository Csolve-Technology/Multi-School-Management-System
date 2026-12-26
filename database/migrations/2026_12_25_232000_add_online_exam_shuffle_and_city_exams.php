<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_online_exams', 'shuffle_enabled')) {
                $table->tinyInteger('shuffle_enabled')->default(1)->after('security_block_selection');
            }
            if (!Schema::hasColumn('sm_online_exams', 'shuffle_times')) {
                $table->unsignedTinyInteger('shuffle_times')->default(4)->after('shuffle_enabled');
            }
            if (!Schema::hasColumn('sm_online_exams', 'exam_scope')) {
                $table->string('exam_scope', 20)->default('school')->after('shuffle_times');
            }
            if (!Schema::hasColumn('sm_online_exams', 'city_online_exam_id')) {
                $table->unsignedBigInteger('city_online_exam_id')->nullable()->after('exam_scope');
            }
        });

        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_student_take_online_exams', 'question_order')) {
                $table->text('question_order')->nullable()->after('monitor_ready_at');
            }
        });

        if (!Schema::hasTable('city_online_exams')) {
            Schema::create('city_online_exams', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->date('date');
                $table->time('start_time');
                $table->time('end_time');
                $table->dateTime('end_date_time')->nullable();
                $table->float('percentage')->nullable();
                $table->text('instruction')->nullable();
                $table->tinyInteger('auto_mark')->default(0);
                $table->tinyInteger('shuffle_enabled')->default(1);
                $table->unsignedTinyInteger('shuffle_times')->default(4);
                $table->tinyInteger('security_enabled')->default(1);
                $table->unsignedTinyInteger('security_max_violations')->default(3);
                $table->string('security_violation_action', 20)->default('submit');
                $table->tinyInteger('security_count_tab_hidden')->default(1);
                $table->tinyInteger('security_count_focus_lost')->default(1);
                $table->tinyInteger('security_count_copy_paste')->default(1);
                $table->unsignedTinyInteger('security_focus_grace_seconds')->default(10);
                $table->tinyInteger('security_block_clipboard')->default(1);
                $table->tinyInteger('security_block_selection')->default(1);
                $table->tinyInteger('status')->default(0);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('city_online_exam_targets')) {
            Schema::create('city_online_exam_targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('city_online_exam_id');
                $table->unsignedInteger('school_id');
                $table->unsignedInteger('class_id');
                $table->unsignedInteger('subject_id');
                $table->text('section_ids')->nullable();
                $table->unsignedInteger('online_exam_id')->nullable();
                $table->unsignedInteger('academic_id')->nullable();
                $table->timestamps();
                $table->unique(['city_online_exam_id', 'school_id'], 'city_exam_school_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('city_online_exam_targets');
        Schema::dropIfExists('city_online_exams');

        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            if (Schema::hasColumn('sm_student_take_online_exams', 'question_order')) {
                $table->dropColumn('question_order');
            }
        });

        Schema::table('sm_online_exams', function (Blueprint $table) {
            $columns = ['shuffle_enabled', 'shuffle_times', 'exam_scope', 'city_online_exam_id'];
            $existing = array_values(array_filter($columns, function ($column) {
                return Schema::hasColumn('sm_online_exams', $column);
            }));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
