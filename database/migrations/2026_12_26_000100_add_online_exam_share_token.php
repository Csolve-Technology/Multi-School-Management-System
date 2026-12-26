<?php

use App\SmOnlineExam;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_online_exams', 'share_token')) {
                $table->string('share_token', 64)->nullable()->unique()->after('exam_code');
            }
        });

        if (!Schema::hasColumn('sm_online_exams', 'share_token')) {
            return;
        }

        DB::table('sm_online_exams')
            ->whereNull('share_token')
            ->orderBy('id')
            ->select('id')
            ->chunkById(100, function ($exams) {
                foreach ($exams as $exam) {
                    DB::table('sm_online_exams')->where('id', $exam->id)->update([
                        'share_token' => SmOnlineExam::generateUniqueShareToken(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('sm_online_exams', function (Blueprint $table) {
            if (Schema::hasColumn('sm_online_exams', 'share_token')) {
                $table->dropUnique(['share_token']);
                $table->dropColumn('share_token');
            }
        });
    }
};
