<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMiddleNameToStudentBulkTemporaries extends Migration
{
    public function up()
    {
        if (Schema::hasTable('student_bulk_temporaries') && !Schema::hasColumn('student_bulk_temporaries', 'middle_name')) {
            Schema::table('student_bulk_temporaries', function (Blueprint $table) {
                $table->string('middle_name', 100)->nullable()->after('first_name');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('student_bulk_temporaries') && Schema::hasColumn('student_bulk_temporaries', 'middle_name')) {
            Schema::table('student_bulk_temporaries', function (Blueprint $table) {
                $table->dropColumn('middle_name');
            });
        }
    }
}
