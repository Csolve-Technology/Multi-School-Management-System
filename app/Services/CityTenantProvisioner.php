<?php

namespace App\Services;

use App\Models\Organization;
use App\SmAcademicYear;
use App\SmGeneralSettings;
use App\SmSchool;
use App\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\RolePermission\Entities\InfixRole;

/**
 * Copies the per-school configuration a fresh tenant needs in order to boot.
 * Shared by city:onboard-school (new tenants) and city:sync-defaults (repairing
 * tenants that were created before a table was added to the clone list).
 */
class CityTenantProvisioner
{
    /** @var callable|null */
    private $logger;

    public function onLog(callable $logger): self
    {
        $this->logger = $logger;
        return $this;
    }

    /**
     * Create a school tenant, admin user, academic year and cloned defaults.
     * Caller should run city:sync-permissions and city:aggregate-metrics afterwards.
     *
     * @param array{
     *   name:string,
     *   domain:string,
     *   email:string,
     *   password:string,
     *   org_id?:int|null,
     *   phone?:string|null,
     *   address?:string|null,
     *   year?:string|null,
     *   template?:int|null,
     *   skip_defaults?:bool
     * } $input
     * @return array{school:SmSchool,email:string,password:string,cloned:int}
     */
    public function onboard(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $domain = Str::slug((string) ($input['domain'] ?? ''), '');
        $email = trim((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $orgId = !empty($input['org_id']) ? (int) $input['org_id'] : null;
        $template = (int) ($input['template'] ?? cityTemplateSchoolId());
        $yearLabel = trim((string) ($input['year'] ?? '')) ?: date('Y');
        $phone = $input['phone'] ?? null;
        $address = $input['address'] ?? null;
        $skipDefaults = !empty($input['skip_defaults']);

        if ($name === '' || $domain === '' || $email === '' || $password === '') {
            throw new \InvalidArgumentException('Name, domain, email and password are required.');
        }
        if (SmSchool::where('domain', $domain)->exists()) {
            throw new \InvalidArgumentException("Domain '{$domain}' already exists.");
        }
        if (User::where('email', $email)->exists()) {
            throw new \InvalidArgumentException("A user with email '{$email}' already exists.");
        }
        if ($orgId && !Organization::where('id', $orgId)->where('active_status', 1)->exists()) {
            throw new \InvalidArgumentException('Organization was not found.');
        }

        DB::beginTransaction();
        try {
            $school = new SmSchool();
            $school->school_name = $name;
            $school->domain = $domain;
            $school->email = $email;
            $school->phone = $phone;
            $school->address = $address;
            $school->active_status = 1;
            $school->is_enabled = 'yes';
            $school->starting_date = date('Y-m-d');
            if ($orgId) {
                $school->organization_id = $orgId;
            }
            $school->save();

            $platformSettings = SmGeneralSettings::where('school_id', $template)->first();
            $gs = null;
            if ($platformSettings) {
                $gs = $platformSettings->replicate();
                $gs->school_id = $school->id;
                $gs->school_name = $name;
                $gs->email = $email;
                $gs->phone = $phone;
                $gs->address = $address;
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

            if ($gs) {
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

            $cloned = 0;
            if (!$skipDefaults) {
                $cloned = $this->cloneDefaults($template, (int) $school->id, (int) $year->id);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'school' => $school->fresh(),
            'email' => $email,
            'password' => $password,
            'cloned' => $cloned,
        ];
    }

    private function log(string $message): void
    {
        if ($this->logger) {
            call_user_func($this->logger, $message);
        }
    }

    /**
     * @return int Number of rows inserted across all tables.
     */
    public function cloneDefaults(int $template, int $schoolId, ?int $academicId = null): int
    {
        if ($template === $schoolId) {
            return 0;
        }

        $inserted = 0;
        foreach ((array) config('city.onboarding_clone_tables', []) as $table) {
            $inserted += $this->cloneTable($table, $template, $schoolId, $academicId);
        }

        $inserted += $this->cloneTheme($template, $schoolId);

        return $inserted;
    }

    private function cloneTable(string $table, int $template, int $schoolId, ?int $academicId): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'school_id')) {
            return 0;
        }

        // Idempotent: never duplicate rows for a tenant that already has them.
        if (DB::table($table)->where('school_id', $schoolId)->exists()) {
            return 0;
        }

        $rows = DB::table($table)->where('school_id', $template)->get();
        if ($rows->isEmpty()) {
            return 0;
        }

        $hasAcademic = Schema::hasColumn($table, 'academic_id');
        $payload = [];
        foreach ($rows as $row) {
            $data = (array) $row;
            unset($data['id']);
            $data['school_id'] = $schoolId;
            if ($hasAcademic && $academicId) {
                $data['academic_id'] = $academicId;
            }
            $payload[] = $data;
        }

        foreach (array_chunk($payload, 200) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        $this->log('cloned ' . count($payload) . ' row(s) into ' . $table);

        return count($payload);
    }

    /**
     * Themes are school scoped and carry their colour values in a pivot table,
     * so they need the new theme id wired through rather than a flat row copy.
     */
    public function cloneTheme(int $template, int $schoolId): int
    {
        if (!Schema::hasTable('themes') || !Schema::hasTable('color_theme')) {
            return 0;
        }

        if (DB::table('themes')->where('school_id', $schoolId)->exists()) {
            return 0;
        }

        $source = DB::table('themes')
            ->where('school_id', $template)
            ->orderByDesc('is_default')
            ->first();

        if (!$source) {
            $source = DB::table('themes')->orderByDesc('is_default')->first();
        }

        if (!$source) {
            return 0;
        }

        $data = (array) $source;
        $sourceId = $data['id'];
        unset($data['id']);
        $data['school_id'] = $schoolId;
        $data['is_default'] = 1;

        $themeId = DB::table('themes')->insertGetId($data);

        $pivots = DB::table('color_theme')->where('theme_id', $sourceId)->get();
        $payload = [];
        foreach ($pivots as $pivot) {
            $row = (array) $pivot;
            unset($row['id']);
            $row['theme_id'] = $themeId;
            $payload[] = $row;
        }

        if ($payload) {
            DB::table('color_theme')->insert($payload);
        }

        Cache::forget('active_theme_school_' . $schoolId);

        $this->log('cloned theme #' . $sourceId . ' as #' . $themeId . ' with ' . count($payload) . ' colour(s)');

        return 1 + count($payload);
    }
}
