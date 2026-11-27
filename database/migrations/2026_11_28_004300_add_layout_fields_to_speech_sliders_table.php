<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speech_sliders', function (Blueprint $table) {
            if (!Schema::hasColumn('speech_sliders', 'layout')) {
                $table->string('layout', 32)->default('featured')->after('image');
            }
            if (!Schema::hasColumn('speech_sliders', 'display_order')) {
                $table->unsignedInteger('display_order')->default(0)->after('layout');
            }
            if (!Schema::hasColumn('speech_sliders', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('display_order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('speech_sliders', function (Blueprint $table) {
            foreach (['layout', 'display_order', 'is_active'] as $column) {
                if (Schema::hasColumn('speech_sliders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
