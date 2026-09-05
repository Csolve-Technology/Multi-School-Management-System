<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddOrthodoxReligionToBaseSetups extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sm_base_setups')) {
            return;
        }

        $now = now();
        $schoolIds = Schema::hasTable('sm_schools')
            ? DB::table('sm_schools')->pluck('id')->all()
            : [1];

        if (!$schoolIds) {
            $schoolIds = [1];
        }

        foreach ($schoolIds as $schoolId) {
            $exists = DB::table('sm_base_setups')
                ->where('base_group_id', 2)
                ->where('school_id', $schoolId)
                ->where('base_setup_name', 'Orthodox')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('sm_base_setups')->insert([
                'base_setup_name' => 'Orthodox',
                'base_group_id' => 2,
                'active_status' => 1,
                'school_id' => $schoolId,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        if (!Schema::hasTable('sm_base_setups')) {
            return;
        }

        DB::table('sm_base_setups')
            ->where('base_group_id', 2)
            ->where('base_setup_name', 'Orthodox')
            ->delete();
    }
}
