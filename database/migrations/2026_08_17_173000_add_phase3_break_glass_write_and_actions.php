<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhase3BreakGlassWriteAndActions extends Migration
{
    public function up()
    {
        if (Schema::hasTable('break_glass_logs') && !Schema::hasColumn('break_glass_logs', 'allow_write')) {
            Schema::table('break_glass_logs', function (Blueprint $table) {
                $table->boolean('allow_write')->default(0)->after('reason');
            });
        }

        if (!Schema::hasTable('break_glass_actions')) {
            Schema::create('break_glass_actions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('break_glass_log_id');
                $table->unsignedInteger('city_user_id');
                $table->unsignedInteger('school_id');
                $table->string('method', 10);
                $table->string('path', 500);
                $table->string('route_name', 191)->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index(['break_glass_log_id', 'created_at'], 'break_glass_actions_log_created');
                $table->index(['school_id', 'created_at'], 'break_glass_actions_school_created');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('break_glass_actions');
        if (Schema::hasTable('break_glass_logs') && Schema::hasColumn('break_glass_logs', 'allow_write')) {
            Schema::table('break_glass_logs', function (Blueprint $table) {
                $table->dropColumn('allow_write');
            });
        }
    }
}
