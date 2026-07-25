<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBreakGlassLogsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('break_glass_logs')) {
            Schema::create('break_glass_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('city_user_id');
                $table->unsignedInteger('school_id');
                $table->text('reason');
                $table->timestamp('started_at');
                $table->timestamp('ended_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();

                $table->index(['city_user_id', 'started_at']);
                $table->index(['school_id', 'started_at']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('break_glass_logs');
    }
}
