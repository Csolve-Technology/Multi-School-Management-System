<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddEthiopiaStudentRegistrationFields extends Migration
{
    public function up()
    {
        if (Schema::hasTable('sm_students')) {
            Schema::table('sm_students', function (Blueprint $table) {
                if (!Schema::hasColumn('sm_students', 'admission_type')) {
                    $table->string('admission_type', 40)->nullable()->after('admission_date');
                }
                if (!Schema::hasColumn('sm_students', 'middle_name')) {
                    $table->string('middle_name', 100)->nullable()->after('first_name');
                }
                if (!Schema::hasColumn('sm_students', 'disability')) {
                    $table->string('disability', 10)->nullable()->after('weight');
                }
                if (!Schema::hasColumn('sm_students', 'disability_description')) {
                    $table->string('disability_description', 500)->nullable()->after('disability');
                }
                if (!Schema::hasColumn('sm_students', 'country_of_birth')) {
                    $table->string('country_of_birth', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'region_of_birth')) {
                    $table->string('region_of_birth', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'zone_of_birth')) {
                    $table->string('zone_of_birth', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'woreda_of_birth')) {
                    $table->string('woreda_of_birth', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'nationality')) {
                    $table->string('nationality', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'region')) {
                    $table->string('region', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'zone')) {
                    $table->string('zone', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'woreda')) {
                    $table->string('woreda', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'kebele')) {
                    $table->string('kebele', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'area')) {
                    $table->string('area', 100)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'student_economic_status')) {
                    $table->string('student_economic_status', 10)->nullable();
                }
                if (!Schema::hasColumn('sm_students', 'parent_status')) {
                    $table->string('parent_status', 40)->nullable();
                }
            });
        }

        if (Schema::hasTable('sm_parents')) {
            Schema::table('sm_parents', function (Blueprint $table) {
                if (!Schema::hasColumn('sm_parents', 'fathers_education_level')) {
                    $table->string('fathers_education_level', 40)->nullable()->after('fathers_occupation');
                }
                if (!Schema::hasColumn('sm_parents', 'mothers_education_level')) {
                    $table->string('mothers_education_level', 40)->nullable()->after('mothers_occupation');
                }
                if (!Schema::hasColumn('sm_parents', 'family_head_gender')) {
                    $table->string('family_head_gender', 20)->nullable()->after('relation');
                }
            });
        }

        $this->seedRegistrationFields();
    }

    public function down()
    {
        if (Schema::hasTable('sm_students')) {
            Schema::table('sm_students', function (Blueprint $table) {
                $cols = [
                    'admission_type', 'middle_name', 'disability', 'disability_description',
                    'country_of_birth', 'region_of_birth', 'zone_of_birth', 'woreda_of_birth',
                    'nationality', 'region', 'zone', 'woreda', 'kebele', 'area',
                    'student_economic_status', 'parent_status',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('sm_students', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('sm_parents')) {
            Schema::table('sm_parents', function (Blueprint $table) {
                foreach (['fathers_education_level', 'mothers_education_level', 'family_head_gender'] as $col) {
                    if (Schema::hasColumn('sm_parents', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('sm_student_registration_fields')) {
            $fields = config('student_ethiopia.registration_fields', []);
            if ($fields) {
                DB::table('sm_student_registration_fields')->whereIn('field_name', $fields)->delete();
            }
        }
    }

    private function seedRegistrationFields(): void
    {
        if (!Schema::hasTable('sm_student_registration_fields') || !Schema::hasTable('sm_schools')) {
            return;
        }

        $fields = config('student_ethiopia.registration_fields', []);
        if (!$fields) {
            return;
        }

        $schools = DB::table('sm_schools')->pluck('id');
        $now = now();

        foreach ($schools as $schoolId) {
            $maxPos = (int) DB::table('sm_student_registration_fields')
                ->where('school_id', $schoolId)
                ->max('position');
            $existing = DB::table('sm_student_registration_fields')
                ->where('school_id', $schoolId)
                ->whereIn('field_name', $fields)
                ->pluck('field_name')
                ->all();

            $rows = [];
            foreach ($fields as $i => $name) {
                if (in_array($name, $existing, true)) {
                    continue;
                }
                $rows[] = [
                    'field_name' => $name,
                    'label_name' => $name,
                    'is_show' => 1,
                    'active_status' => 1,
                    'is_required' => 0,
                    'is_system_required' => 0,
                    'student_edit' => in_array($name, ['middle_name', 'disability', 'disability_description', 'nationality', 'region', 'zone', 'woreda', 'kebele', 'area'], true) ? 1 : 0,
                    'parent_edit' => in_array($name, ['fathers_education_level', 'mothers_education_level', 'family_head_gender', 'parent_status'], true) ? 1 : 0,
                    'type' => 1,
                    'position' => $maxPos + $i + 1,
                    'school_id' => $schoolId,
                    'academic_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows) {
                DB::table('sm_student_registration_fields')->insert($rows);
            }

            Cache::forget('student_field_' . $schoolId);
        }
    }
}
