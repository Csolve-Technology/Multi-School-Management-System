<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('languages') || !Schema::hasTable('sm_languages')) {
            return;
        }

        $om = DB::table('languages')->where('code', 'om')->first();
        if (!$om) {
            $omId = DB::table('languages')->insertGetId([
                'code' => 'om',
                'name' => 'Afan Oromo',
                'native' => 'Afaan Oromoo',
                'rtl' => 0,
                'active_status' => 0,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $om = DB::table('languages')->where('id', $omId)->first();
        } else {
            DB::table('languages')->where('id', $om->id)->update([
                'name' => 'Afan Oromo',
                'native' => 'Afaan Oromoo',
                'updated_at' => now(),
            ]);
        }

        $am = DB::table('languages')->where('code', 'am')->first();
        if (!$am) {
            return;
        }

        $locales = [
            'am' => ['name' => 'Amharic', 'native' => 'አማርኛ', 'lang_id' => $am->id],
            'om' => ['name' => 'Afan Oromo', 'native' => 'Afaan Oromoo', 'lang_id' => $om->id],
        ];

        $schoolIds = DB::table('sm_schools')->pluck('id');
        foreach ($schoolIds as $schoolId) {
            foreach ($locales as $code => $meta) {
                $exists = DB::table('sm_languages')
                    ->where('school_id', $schoolId)
                    ->where('language_universal', $code)
                    ->exists();

                if (!$exists) {
                    DB::table('sm_languages')->insert([
                        'language_name' => $meta['name'],
                        'native' => $meta['native'],
                        'language_universal' => $code,
                        'lang_id' => $meta['lang_id'],
                        'active_status' => 0,
                        'school_id' => $schoolId,
                        'created_by' => 1,
                        'updated_by' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('sm_languages')) {
            return;
        }

        DB::table('sm_languages')->whereIn('language_universal', ['am', 'om'])->delete();
        // Keep `languages` catalog row for om (shared reference data).
    }
};
