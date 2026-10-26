<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_online_exams', 'exam_code')) {
                $table->string('exam_code', 6)->nullable()->after('status');
                $table->index(['school_id', 'exam_code'], 'sm_online_exams_school_exam_code_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (Schema::hasColumn('sm_online_exams', 'exam_code')) {
                $table->dropIndex('sm_online_exams_school_exam_code_index');
                $table->dropColumn('exam_code');
            }
        });
    }
};
