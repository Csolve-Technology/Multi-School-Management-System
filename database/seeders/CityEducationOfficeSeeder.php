<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CityEducationOfficeSeeder extends Seeder
{
    public function run()
    {
        $org = Organization::firstOrCreate(
            ['name' => 'City Education Office', 'type' => 'city'],
            ['active_status' => 1, 'parent_id' => null]
        );

        if (function_exists('ensureCityOfficerRole')) {
            ensureCityOfficerRole();
        }

        // Attach platform superadmin users to the city org when present
        if (Schema::hasTable('organization_user')) {
            $admins = User::where('school_id', 1)->where('role_id', 1)->where('is_administrator', 'yes')->get();
            foreach ($admins as $admin) {
                if (!$org->users()->where('user_id', $admin->id)->exists()) {
                    $org->users()->attach($admin->id, ['access_level' => 'admin']);
                }
            }
        }

        // Assign existing non-platform schools to the city org if unassigned
        if (Schema::hasColumn('sm_schools', 'organization_id')) {
            DB::table('sm_schools')
                ->where('id', '!=', 1)
                ->whereNull('organization_id')
                ->update(['organization_id' => $org->id]);
        }

        $this->command && $this->command->info("City organization ready (id={$org->id}).");
    }
}
