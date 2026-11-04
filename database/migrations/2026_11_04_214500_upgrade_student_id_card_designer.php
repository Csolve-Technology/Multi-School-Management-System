<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sm_student_id_cards', function (Blueprint $table) {
            if (!Schema::hasColumn('sm_student_id_cards', 'background_img_back')) {
                $table->string('background_img_back')->nullable()->after('background_img');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'stamp_img')) {
                $table->string('stamp_img')->nullable()->after('signature');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'layout_json')) {
                $table->longText('layout_json')->nullable()->after('profile_image');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'designer_mode')) {
                $table->tinyInteger('designer_mode')->default(0)->after('layout_json');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'fan')) {
                $table->string('fan', 10)->default('0')->after('blood');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'gender')) {
                $table->string('gender', 10)->default('0')->after('fan');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'guardian_name')) {
                $table->string('guardian_name', 10)->default('0')->after('gender');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'guardian_phone')) {
                $table->string('guardian_phone', 10)->default('0')->after('guardian_name');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'academic_year')) {
                $table->string('academic_year', 10)->default('0')->after('guardian_phone');
            }
            if (!Schema::hasColumn('sm_student_id_cards', 'qr_code')) {
                $table->string('qr_code', 10)->default('0')->after('academic_year');
            }
        });

        if (Schema::hasTable('sm_general_settings') && !Schema::hasColumn('sm_general_settings', 'enable_advanced_id_card')) {
            Schema::table('sm_general_settings', function (Blueprint $table) {
                $table->tinyInteger('enable_advanced_id_card')->default(0)->after('school_id');
            });
        }

        // Activate advanced ID designer for Mechara Secondary School only.
        if (Schema::hasTable('sm_schools') && Schema::hasColumn('sm_general_settings', 'enable_advanced_id_card')) {
            $mecharaIds = DB::table('sm_schools')
                ->where(function ($q) {
                    $q->where('school_name', 'like', '%Mechara Secondary%')
                        ->orWhere('domain', 'mechara');
                })
                ->pluck('id')
                ->all();

            if (!empty($mecharaIds)) {
                DB::table('sm_general_settings')
                    ->whereIn('school_id', $mecharaIds)
                    ->update(['enable_advanced_id_card' => 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sm_student_id_cards', function (Blueprint $table) {
            foreach ([
                'background_img_back', 'stamp_img', 'layout_json', 'designer_mode',
                'fan', 'gender', 'guardian_name', 'guardian_phone', 'academic_year', 'qr_code',
            ] as $col) {
                if (Schema::hasColumn('sm_student_id_cards', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        if (Schema::hasColumn('sm_general_settings', 'enable_advanced_id_card')) {
            Schema::table('sm_general_settings', function (Blueprint $table) {
                $table->dropColumn('enable_advanced_id_card');
            });
        }
    }
};
