<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCityAdminLogsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('city_admin_logs')) {
            return;
        }

        Schema::create('city_admin_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('actor_user_id');
            $table->string('action', 64);
            $table->unsignedInteger('school_id')->nullable();
            $table->string('payload_summary', 1000)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['actor_user_id', 'created_at'], 'city_admin_logs_actor_created');
            $table->index(['school_id', 'created_at'], 'city_admin_logs_school_created');
            $table->index(['action', 'created_at'], 'city_admin_logs_action_created');
        });
    }

    public function down()
    {
        Schema::dropIfExists('city_admin_logs');
    }
}
