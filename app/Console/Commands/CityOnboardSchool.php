<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\CityTenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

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
        $domain = Str::slug($this->argument('domain'), '');
        $email = $this->option('email') ?: ($domain . '@cityedu.local');
        $password = $this->option('password') ?: Str::random(12);
        $orgId = $this->option('org');
        $template = (int) ($this->option('template') ?: cityTemplateSchoolId());

        if ($domain === '') {
            $this->error('Domain must contain at least one alphanumeric character.');
            return 1;
        }

        if (!$orgId) {
            $org = Organization::where('type', 'city')->where('active_status', 1)->first();
            $orgId = $org ? $org->id : null;
        }

        try {
            $result = (new CityTenantProvisioner())
                ->onLog(function ($message) {
                    $this->line('  ' . $message);
                })
                ->onboard([
                    'name' => $this->argument('name'),
                    'domain' => $domain,
                    'email' => $email,
                    'password' => $password,
                    'org_id' => $orgId,
                    'phone' => $this->option('phone'),
                    'address' => $this->option('address'),
                    'year' => $this->option('year') ?: date('Y'),
                    'template' => $template,
                    'skip_defaults' => (bool) $this->option('skip-defaults'),
                ]);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }

        $school = $result['school'];

        // Outside the transaction: permission rows are bulky and safe to re-run.
        $this->call('city:sync-permissions', ['--school' => $school->id, '--from' => $template]);
        $this->call('city:aggregate-metrics', ['--school' => $school->id]);

        $this->info("School created: id={$school->id}, domain={$school->domain}");
        $this->line('  Admin login : ' . $result['email']);
        $this->line('  Password    : ' . $result['password']);
        if (config('city.subdomain_routing')) {
            $this->line('  URL         : https://' . $school->domain . '.' . config('app.short_url'));
        } else {
            $this->line('  URL         : ' . config('app.url') . ' (subdomain routing disabled)');
        }

        return 0;
    }
}
