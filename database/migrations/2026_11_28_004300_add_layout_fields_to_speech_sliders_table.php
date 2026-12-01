<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive only: adds layout helpers used by the new Frontend CMS speech slider UI.
     * Existing name / designation / speech / image / school_id rows are never modified
     * except for safe defaults on the new columns and a display_order backfill that
     * mirrors the previous natural id order.
     */
    public function up(): void
    {
        if (!Schema::hasTable('speech_sliders')) {
            return;
        }

        $addedLayout = !Schema::hasColumn('speech_sliders', 'layout');
        $addedOrder = !Schema::hasColumn('speech_sliders', 'display_order');
        $addedActive = !Schema::hasColumn('speech_sliders', 'is_active');

        Schema::table('speech_sliders', function (Blueprint $table) use ($addedLayout, $addedOrder, $addedActive) {
            if ($addedLayout) {
                $table->string('layout', 32)->default('featured')->after('image');
            }
            if ($addedOrder) {
                $table->unsignedInteger('display_order')->default(0)->after('image');
            }
            if ($addedActive) {
                $table->boolean('is_active')->default(true)->after('image');
            }
        });

        // Preserve previous list order (by id) when display_order is newly introduced.
        if ($addedOrder) {
            $rows = DB::table('speech_sliders')
                ->orderBy('school_id')
                ->orderBy('id')
                ->get(['id', 'school_id']);

            $counters = [];
            foreach ($rows as $row) {
                $schoolId = (int) $row->school_id;
                $counters[$schoolId] = ($counters[$schoolId] ?? 0) + 1;
                DB::table('speech_sliders')
                    ->where('id', $row->id)
                    ->update(['display_order' => $counters[$schoolId]]);
            }
        }

        // Keep every existing speech visible and in the featured bucket until CMS edits.
        if ($addedLayout) {
            DB::table('speech_sliders')->whereNull('layout')->update(['layout' => 'featured']);
        }
        if ($addedActive) {
            DB::table('speech_sliders')->whereNull('is_active')->update(['is_active' => 1]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('speech_sliders')) {
            return;
        }

        Schema::table('speech_sliders', function (Blueprint $table) {
            foreach (['layout', 'display_order', 'is_active'] as $column) {
                if (Schema::hasColumn('speech_sliders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
