<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\SmAcademicYear;
use App\SmGeneralSettings;
use App\SmSchool;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\RolePermission\Entities\InfixRole;

/**
 * Gives the City Education Office its own tenant so no real school has to double
 * as the platform, and every school (including the first one installed) shows up
 * on the aggregated dashboard.
 */
class CitySetupOffice extends Command
{
    protected $signature = 'city:setup-office
        {--name=City Education Office : Organization and tenant display name}
        {--domain=cityoffice : Subdomain key for the office tenant}
        {--email= : City officer login email}
        {--password= : City officer password}
        {--assign-all : Assign every existing school to the city organization}';

    protected $description = 'Provision the City Education Office tenant, organization and officer account';

    public function handle()
    {
        $name = $this->option('name');
        $domain = Str::slug($this->option('domain'), '');
        $email = $this->option('email') ?: ($domain . '@cityedu.local');
        $password = $this->option('password') ?: Str::random(12);

        $org = Organization::firstOrCreate(
            ['name' => $name, 'type' => 'city'],
            ['active_status' => 1, 'parent_id' => null]
        );
        $this->info("Organization ready: id={$org->id} ({$org->name})");

        $role = null;
        if (class_exists(InfixRole::class)) {
            $role = InfixRole::firstOrCreate(
                ['name' => config('city.city_role_name', 'City Education Officer')],
                [
                    'type' => 'System',
                    'active_status' => 1,
                    'is_saas' => 1,
                    'school_id' => cityPlatformSchoolId(),
                    'created_by' => 1,
                    'updated_by' => 1,
                ]
            );
            $this->info("Role ready: id={$role->id} ({$role->name})");
        }

        $office = SmSchool::where('domain', $domain)->first();

        DB::beginTransaction();
        try {
            if (!$office) {
                $office = new SmSchool();
                $office->school_name = $name;
                $office->domain = $domain;
                $office->email = $email;
                $office->active_status = 1;
                $office->is_enabled = 'yes';
                $office->starting_date = date('Y-m-d');
                $office->save();

                $template = SmGeneralSettings::first();
                if ($template) {
                    $gs = $template->replicate();
                    $gs->school_id = $office->id;
                    $gs->school_name = $name;
                    $gs->email = $email;
                    $gs->save();

                    $year = new SmAcademicYear();
                    $year->year = date('Y');
                    $year->title = date('Y') . ' Reporting Year';
                    $year->starting_date = date('Y') . '-01-01';
                    $year->ending_date = date('Y') . '-12-31';
                    $year->active_status = 1;
                    $year->school_id = $office->id;
                    $year->save();

                    $gs->session_id = $year->id;
                    $gs->save();
                }

                $this->info("City Office tenant created: id={$office->id}, domain={$domain}");
            } else {
                $this->line("City Office tenant already exists: id={$office->id}");
            }

            // The office tenant is not a school, so it must stay out of the org.
            if (Schema::hasColumn('sm_schools', 'organization_id') && $office->organization_id) {
                DB::table('sm_schools')->where('id', $office->id)->update(['organization_id' => null]);
            }

            $officer = User::where('email', $email)->first();
            if (!$officer) {
                $officer = new User();
                $officer->role_id = $role ? $role->id : 1;
                $officer->full_name = $name;
                $officer->email = $email;
                $officer->username = $email;
                $officer->password = Hash::make($password);
                $officer->school_id = $office->id;
                $officer->is_administrator = 'no';
                $officer->active_status = 1;
                $officer->save();
                $this->info("City officer created: {$email} / {$password}");
            } else {
                $this->line("City officer already exists: {$email}");
            }

            if (!$org->users()->where('user_id', $officer->id)->exists()) {
                $org->users()->attach($officer->id, ['access_level' => 'admin']);
            }

            if ($this->option('assign-all') && Schema::hasColumn('sm_schools', 'organization_id')) {
                $assigned = DB::table('sm_schools')
                    ->where('id', '!=', $office->id)
                    ->whereNull('organization_id')
                    ->update(['organization_id' => $org->id]);
                $this->info("Assigned {$assigned} school(s) to the city organization.");
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());
            return 1;
        }

        $this->call('city:sync-defaults', ['--school' => $office->id]);

        $this->newLine();
        $this->warn('Set this in .env so the office tenant is treated as the platform:');
        $this->line('  CITY_PLATFORM_SCHOOL_ID=' . $office->id);
        $this->line('Then run: php artisan config:clear');

        return 0;
    }
}
