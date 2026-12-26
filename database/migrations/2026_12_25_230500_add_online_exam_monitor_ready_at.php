<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_student_take_online_exams', 'monitor_ready_at')) {
                $table->timestamp('monitor_ready_at')->nullable()->after('last_violation_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sm_student_take_online_exams', function (Blueprint $table) {
            if (Schema::hasColumn('sm_student_take_online_exams', 'monitor_ready_at')) {
                $table->dropColumn('monitor_ready_at');
            }
        });
    }
};
