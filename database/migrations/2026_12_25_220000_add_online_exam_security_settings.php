<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_online_exams', 'security_enabled')) {
                $table->tinyInteger('security_enabled')->default(1)->after('auto_mark');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_max_violations')) {
                $table->unsignedTinyInteger('security_max_violations')->default(3)->after('security_enabled');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_violation_action')) {
                $table->string('security_violation_action', 20)->default('submit')->after('security_max_violations');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_count_tab_hidden')) {
                $table->tinyInteger('security_count_tab_hidden')->default(1)->after('security_violation_action');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_count_focus_lost')) {
                $table->tinyInteger('security_count_focus_lost')->default(1)->after('security_count_tab_hidden');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_count_copy_paste')) {
                $table->tinyInteger('security_count_copy_paste')->default(1)->after('security_count_focus_lost');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_focus_grace_seconds')) {
                $table->unsignedTinyInteger('security_focus_grace_seconds')->default(10)->after('security_count_copy_paste');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_block_clipboard')) {
                $table->tinyInteger('security_block_clipboard')->default(1)->after('security_focus_grace_seconds');
            }
            if (!Schema::hasColumn('sm_online_exams', 'security_block_selection')) {
                $table->tinyInteger('security_block_selection')->default(1)->after('security_block_clipboard');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            $columns = [
                'security_enabled',
                'security_max_violations',
                'security_violation_action',
                'security_count_tab_hidden',
                'security_count_focus_lost',
                'security_count_copy_paste',
                'security_focus_grace_seconds',
                'security_block_clipboard',
                'security_block_selection',
            ];
            $existing = array_values(array_filter($columns, function ($column) {
                return Schema::hasColumn('sm_online_exams', $column);
            }));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
