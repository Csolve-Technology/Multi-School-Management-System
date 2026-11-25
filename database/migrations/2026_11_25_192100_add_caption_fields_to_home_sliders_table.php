<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_sliders', function (Blueprint $table) {
            if (!Schema::hasColumn('home_sliders', 'eyebrow')) {
                $table->string('eyebrow')->nullable()->after('link');
            }
            if (!Schema::hasColumn('home_sliders', 'title')) {
                $table->string('title')->nullable()->after('eyebrow');
            }
            if (!Schema::hasColumn('home_sliders', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('home_sliders', function (Blueprint $table) {
            foreach (['eyebrow', 'title', 'description'] as $column) {
                if (Schema::hasColumn('home_sliders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
