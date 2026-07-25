<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\CityTenantProvisioner;
use App\SmAcademicYear;
use App\SmGeneralSettings;
use App\SmSchool;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\RolePermission\Entities\InfixRole;

class CityOnboardSchool extends Command
{
    protected $signature = 'city:onboard-school
        {name : School display name}
        {domain : Subdomain key (e.g. schoola)}
        {--email= : School admin email}
        {--password= : School admin password}
        {--org= : Organization id (City Education Office)}
        {--phone=}
        {--address=}
        {--year= : Academic year label, defaults to the current year}
        {--template= : School id to copy settings and permissions from}
        {--skip-defaults : Do not clone the default settings rows}';

    protected $description = 'Onboard an independent school tenant for the city platform';

    public function handle()
    {
        $name = $this->argument('name');
        $domain = Str::slug($this->argument('domain'), '');
        $email = $this->option('email') ?: ($domain . '@cityedu.local');
        $password = $this->option('password') ?: Str::random(12);
        $orgId = $this->option('org');
        $template = (int) ($this->option('template') ?: cityTemplateSchoolId());
        $yearLabel = $this->option('year') ?: date('Y');

        if ($domain === '') {
            $this->error('Domain must contain at least one alphanumeric character.');
            return 1;
        }

        if (SmSchool::where('domain', $domain)->exists()) {
            $this->error("Domain '{$domain}' already exists.");
            return 1;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("A user with email '{$email}' already exists. Pass a different --email.");
            return 1;
        }

        if (!$orgId) {
            $org = Organization::where('type', 'city')->where('active_status', 1)->first();
            $orgId = $org ? $org->id : null;
        }

        DB::beginTransaction();
        try {
            $school = new SmSchool();
            $school->school_name = $name;
            $school->domain = $domain;
            $school->email = $email;
            $school->phone = $this->option('phone');
            $school->address = $this->option('address');
            $school->active_status = 1;
            $school->is_enabled = 'yes';
            $school->starting_date = date('Y-m-d');
            if ($orgId) {
                $school->organization_id = (int) $orgId;
            }
            $school->save();

            $platformSettings = SmGeneralSettings::where('school_id', $template)->first();
            if ($platformSettings) {
                $gs = $platformSettings->replicate();
                $gs->school_id = $school->id;
                $gs->school_name = $name;
                $gs->email = $email;
                $gs->phone = $this->option('phone');
                $gs->address = $this->option('address');
                $gs->save();
            }

            $year = new SmAcademicYear();
            $year->year = $yearLabel;
            $year->title = $yearLabel . ' Academic Year';
            $year->starting_date = $yearLabel . '-01-01';
            $year->ending_date = $yearLabel . '-12-31';
            $year->active_status = 1;
            $year->school_id = $school->id;
            $year->save();

            if (isset($gs)) {
                $gs->session_id = $year->id;
                $gs->save();
            }

            $roleId = 1;
            if (class_exists(InfixRole::class)) {
                $adminRole = InfixRole::where('name', 'Super admin')->orWhere('id', 1)->first();
                if ($adminRole) {
                    $roleId = $adminRole->id;
                }
            }

            $user = new User();
            $user->role_id = $roleId;
            $user->full_name = $name . ' Admin';
            $user->email = $email;
            $user->username = $email;
            $user->password = Hash::make($password);
            $user->school_id = $school->id;
            $user->is_administrator = 'no';
            $user->active_status = 1;
            $user->save();

            if (!$this->option('skip-defaults')) {
                (new CityTenantProvisioner())
                    ->onLog(function ($message) {
                        $this->line('  ' . $message);
                    })
                    ->cloneDefaults($template, (int) $school->id, (int) $year->id);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());
            return 1;
        }

        // Outside the transaction: permission rows are bulky and safe to re-run.
        $this->call('city:sync-permissions', ['--school' => $school->id, '--from' => $template]);
        $this->call('city:aggregate-metrics', ['--school' => $school->id]);

        $this->info("School created: id={$school->id}, domain={$domain}");
        $this->line("  Admin login : {$email}");
        $this->line("  Password    : {$password}");
        if (config('city.subdomain_routing')) {
            $this->line('  URL         : https://' . $domain . '.' . config('app.short_url'));
        } else {
            $this->line('  URL         : ' . config('app.url') . ' (subdomain routing disabled)');
        }

        return 0;
    }

}
