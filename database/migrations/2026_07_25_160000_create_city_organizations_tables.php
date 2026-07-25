<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCityOrganizationsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('organizations')) {
            Schema::create('organizations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 200);
                $table->enum('type', ['city', 'region', 'group'])->default('city');
                $table->unsignedInteger('parent_id')->nullable();
                $table->tinyInteger('active_status')->default(1);
                $table->timestamps();

                $table->foreign('parent_id')->references('id')->on('organizations')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('organization_user')) {
            Schema::create('organization_user', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('organization_id');
                $table->unsignedInteger('user_id');
                $table->enum('access_level', ['viewer', 'officer', 'admin'])->default('officer');
                $table->timestamps();

                $table->unique(['organization_id', 'user_id']);
                $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('sm_schools') && !Schema::hasColumn('sm_schools', 'organization_id')) {
            Schema::table('sm_schools', function (Blueprint $table) {
                $table->unsignedInteger('organization_id')->nullable()->after('id');
                $table->index('organization_id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('sm_schools') && Schema::hasColumn('sm_schools', 'organization_id')) {
            Schema::table('sm_schools', function (Blueprint $table) {
                $table->dropColumn('organization_id');
            });
        }
        Schema::dropIfExists('organization_user');
        Schema::dropIfExists('organizations');
    }
}
