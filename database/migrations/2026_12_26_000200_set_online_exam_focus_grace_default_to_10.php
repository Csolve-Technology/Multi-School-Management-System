<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setGraceDefault('sm_online_exams', 10, 2);
        $this->setGraceDefault('city_online_exams', 10, 2);
    }

    public function down(): void
    {
        $this->setGraceDefault('sm_online_exams', 2, 10);
        $this->setGraceDefault('city_online_exams', 2, 10);
    }

    private function setGraceDefault(string $table, int $default, int $previousDefault): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'security_focus_grace_seconds')) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `security_focus_grace_seconds` TINYINT UNSIGNED NOT NULL DEFAULT {$default}");

        DB::table($table)
            ->where('security_focus_grace_seconds', $previousDefault)
            ->update(['security_focus_grace_seconds' => $default]);
    }
};
