<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSmOnlineExamSectionsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sm_online_exam_sections')) {
            Schema::create('sm_online_exam_sections', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('online_exam_id');
                $table->unsignedInteger('section_id');
                $table->timestamps();
                $table->unique(['online_exam_id', 'section_id'], 'online_exam_section_unique');
                $table->index('section_id');
            });
        }

        $now = now();
        $rows = DB::table('sm_online_exams')->whereNotNull('section_id')->select('id', 'section_id')->get();
        foreach ($rows as $row) {
            DB::table('sm_online_exam_sections')->updateOrInsert(
                ['online_exam_id' => $row->id, 'section_id' => $row->section_id],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down()
    {
        Schema::dropIfExists('sm_online_exam_sections');
    }
}
