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
                // Both columns are used across the app (getAcademicId → session_id,
                // some modules/scopes → academic_id). Leaving academic_id on the
                // template year hides classes/students for the new tenant.
                $gs->session_id = $year->id;
                $gs->academic_id = $year->id;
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
        $inserted += $this->ensureRegistrationFields($template, $schoolId, $academicId);
        $inserted += $this->ensureBaseSetups($template, $schoolId);
        $this->repairTenantAcademic($schoolId, $academicId);

        return $inserted;
    }

    /**
     * Point session_id and academic_id at the tenant's own active year.
     * Replicated general_settings keep the template school's academic_id otherwise.
     */
    public function repairTenantAcademic(int $schoolId, ?int $academicId = null): void
    {
        if (!Schema::hasTable('sm_general_settings')) {
            return;
        }

        if (!$academicId) {
            $academicId = (int) DB::table('sm_academic_years')
                ->where('school_id', $schoolId)
                ->where('active_status', 1)
                ->orderByDesc('id')
                ->value('id');
        }
        if (!$academicId) {
            $academicId = (int) DB::table('sm_academic_years')
                ->where('school_id', $schoolId)
                ->orderByDesc('id')
                ->value('id');
        }
        if (!$academicId) {
            return;
        }

        $payload = ['session_id' => $academicId];
        if (Schema::hasColumn('sm_general_settings', 'academic_id')) {
            $payload['academic_id'] = $academicId;
        }

        $updated = DB::table('sm_general_settings')
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($academicId) {
                $q->where('session_id', '!=', $academicId)
                    ->orWhereNull('session_id');
                if (Schema::hasColumn('sm_general_settings', 'academic_id')) {
                    $q->orWhere('academic_id', '!=', $academicId)->orWhereNull('academic_id');
                }
            })
            ->update($payload);

        if ($updated) {
            $this->log('aligned session_id/academic_id → #' . $academicId);
        }
    }

    /**
     * Genders / religions / blood groups must exist per tenant or admission forms fail.
     * Idempotent: only inserts names the tenant is still missing.
     */
    public function ensureBaseSetups(int $template, int $schoolId): int
    {
        if (!Schema::hasTable('sm_base_setups') || !Schema::hasColumn('sm_base_setups', 'school_id')) {
            return 0;
        }

        $source = DB::table('sm_base_setups')->where('school_id', $template)->get();
        if ($source->isEmpty()) {
            return 0;
        }

        $existing = DB::table('sm_base_setups')
            ->where('school_id', $schoolId)
            ->get()
            ->map(function ($row) {
                return strtolower(trim((string) $row->base_group_id) . ':' . trim((string) $row->base_setup_name));
            })
            ->all();

        $now = now();
        $payload = [];
        foreach ($source as $row) {
            $key = strtolower(trim((string) $row->base_group_id) . ':' . trim((string) $row->base_setup_name));
            if (in_array($key, $existing, true)) {
                continue;
            }
            $data = (array) $row;
            unset($data['id']);
            $data['school_id'] = $schoolId;
            $data['created_at'] = $data['created_at'] ?? $now;
            $data['updated_at'] = $now;
            $payload[] = $data;
            $existing[] = $key;
        }

        if (!$payload) {
            return 0;
        }

        foreach (array_chunk($payload, 200) as $chunk) {
            DB::table('sm_base_setups')->insert($chunk);
        }

        $this->log('added ' . count($payload) . ' missing base setup(s)');

        return count($payload);
    }

    /**
     * Student/staff field lists and custom fields must exist per tenant or
     * admission forms and General Settings → Student Field List are empty.
     */
    public function ensureRegistrationFields(int $template, int $schoolId, ?int $academicId = null): int
    {
        $inserted = 0;
        if (!Schema::hasTable('sm_student_registration_fields')
            || !DB::table('sm_student_registration_fields')->where('school_id', $schoolId)->exists()) {
            $cloned = $this->cloneTable('sm_student_registration_fields', $template, $schoolId, $academicId);
            if ($cloned === 0) {
                $cloned = $this->seedStudentRegistrationFields($schoolId, $academicId);
            }
            $inserted += $cloned;
            Cache::forget('student_field_' . $schoolId);
        } else {
            $inserted += $this->ensureMissingStudentRegistrationFields($schoolId, $academicId);
        }

        if (Schema::hasTable('sm_staff_registration_fields')
            && !DB::table('sm_staff_registration_fields')->where('school_id', $schoolId)->exists()) {
            $cloned = $this->cloneTable('sm_staff_registration_fields', $template, $schoolId, $academicId);
            if ($cloned === 0) {
                $cloned = $this->seedStaffRegistrationFields($schoolId, $academicId);
            }
            $inserted += $cloned;
        }

        return $inserted;
    }

    /**
     * Add newly introduced Ethiopia reporting fields without wiping existing toggles.
     */
    private function ensureMissingStudentRegistrationFields(int $schoolId, ?int $academicId): int
    {
        $fields = config('student_ethiopia.registration_fields', []);
        if (!$fields || !Schema::hasTable('sm_student_registration_fields')) {
            return 0;
        }

        $existing = DB::table('sm_student_registration_fields')
            ->where('school_id', $schoolId)
            ->whereIn('field_name', $fields)
            ->pluck('field_name')
            ->all();

        $missing = array_values(array_diff($fields, $existing));
        if (!$missing) {
            return 0;
        }

        $maxPos = (int) DB::table('sm_student_registration_fields')
            ->where('school_id', $schoolId)
            ->max('position');
        $now = now();
        $rows = [];
        foreach ($missing as $i => $name) {
            $rows[] = [
                'field_name' => $name,
                'label_name' => $name,
                'is_show' => 1,
                'active_status' => 1,
                'is_required' => 0,
                'student_edit' => 0,
                'parent_edit' => 0,
                'type' => 1,
                'position' => $maxPos + $i + 1,
                'school_id' => $schoolId,
                'academic_id' => $academicId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('sm_student_registration_fields')->insert($rows);
        Cache::forget('student_field_' . $schoolId);
        $this->log('added ' . count($rows) . ' missing student registration field(s)');

        return count($rows);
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

        if ($table === 'sm_header_menu_managers') {
            $this->remapHeaderMenuParents($schoolId);
        }

        $this->log('cloned ' . count($payload) . ' row(s) into ' . $table);

        return count($payload);
    }

    /**
     * Flat-copy keeps template parent_id values. Remap each child to the new
     * school's menu row that shares the same title/theme as the old parent.
     */
    private function remapHeaderMenuParents(int $schoolId): void
    {
        $menus = DB::table('sm_header_menu_managers')
            ->where('school_id', $schoolId)
            ->get(['id', 'parent_id', 'title', 'theme']);

        if ($menus->isEmpty()) {
            return;
        }

        $byThemeTitle = [];
        foreach ($menus as $menu) {
            $byThemeTitle[$menu->theme . '|' . $menu->title] = (int) $menu->id;
        }

        foreach ($menus as $menu) {
            if (!$menu->parent_id) {
                continue;
            }

            $oldParent = DB::table('sm_header_menu_managers')
                ->where('id', $menu->parent_id)
                ->first(['id', 'title', 'theme', 'school_id']);

            if (!$oldParent) {
                continue;
            }

            // Already points at a menu in this school.
            if ((int) $oldParent->school_id === $schoolId) {
                continue;
            }

            $key = $menu->theme . '|' . $oldParent->title;
            if (!isset($byThemeTitle[$key])) {
                continue;
            }

            $newParentId = $byThemeTitle[$key];
            if ($newParentId === (int) $menu->parent_id) {
                continue;
            }

            DB::table('sm_header_menu_managers')
                ->where('id', $menu->id)
                ->update(['parent_id' => $newParentId]);
        }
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

    private function seedStudentRegistrationFields(int $schoolId, ?int $academicId): int
    {
        if (!Schema::hasTable('sm_student_registration_fields')) {
            return 0;
        }

        $fields = [
            'session', 'class', 'section', 'roll_number', 'admission_number', 'first_name', 'middle_name', 'last_name',
            'gender', 'date_of_birth', 'blood_group', 'email_address', 'caste', 'phone_number', 'religion',
            'admission_date', 'admission_type', 'student_category_id', 'student_group_id', 'height', 'weight',
            'disability', 'disability_description', 'photo',
            'fathers_name', 'fathers_occupation', 'fathers_education_level', 'fathers_phone', 'fathers_photo',
            'mothers_name', 'mothers_occupation', 'mothers_education_level', 'mothers_phone', 'mothers_photo',
            'family_head_gender',
            'guardians_name', 'guardians_email',
            'guardians_photo', 'guardians_phone', 'guardians_occupation', 'guardians_address',
            'current_address', 'permanent_address', 'region', 'zone', 'woreda', 'kebele', 'area',
            'country_of_birth', 'region_of_birth', 'zone_of_birth', 'woreda_of_birth', 'nationality',
            'student_economic_status', 'parent_status',
            'route', 'vehicle', 'dormitory_name', 'room_number',
            'national_id_number', 'local_id_number', 'bank_account_number', 'bank_name',
            'previous_school_details', 'additional_notes', 'ifsc_code', 'document_file_1', 'document_file_2',
            'document_file_3', 'document_file_4', 'custom_field',
        ];

        $required = ['session', 'class', 'section', 'first_name', 'last_name', 'gender', 'date_of_birth', 'guardians_email', 'phone_number'];
        $studentEdit = ['roll_number', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'phone_number', 'email_address', 'disability', 'disability_description', 'nationality', 'region', 'zone', 'woreda', 'kebele', 'area'];
        $parentEdit = [
            'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'phone_number', 'email_address',
            'fathers_name', 'fathers_occupation', 'fathers_education_level', 'fathers_phone', 'fathers_photo', 'mothers_name',
            'mothers_occupation', 'mothers_education_level', 'mothers_phone', 'mothers_photo', 'family_head_gender',
            'guardians_name', 'guardians_email',
            'guardians_photo', 'guardians_phone', 'guardians_occupation', 'guardians_address',
            'current_address', 'permanent_address', 'parent_status',
        ];

        $now = now();
        $rows = [];
        foreach ($fields as $position => $name) {
            $rows[] = [
                'field_name' => $name,
                'label_name' => $name,
                'is_show' => 1,
                'active_status' => 1,
                'is_required' => in_array($name, $required, true) ? 1 : 0,
                'is_system_required' => in_array($name, $required, true) ? 1 : 0,
                'student_edit' => in_array($name, $studentEdit, true) ? 1 : 0,
                'parent_edit' => in_array($name, $parentEdit, true) ? 1 : 0,
                'type' => 1,
                'position' => $position + 1,
                'school_id' => $schoolId,
                'academic_id' => $academicId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('sm_student_registration_fields')->insert($rows);
        $this->log('seeded ' . count($rows) . ' student registration field(s)');

        return count($rows);
    }

    private function seedStaffRegistrationFields(int $schoolId, ?int $academicId): int
    {
        if (!Schema::hasTable('sm_staff_registration_fields')) {
            return 0;
        }

        $fields = [
            'staff_no', 'role', 'department', 'designation', 'first_name', 'last_name', 'fathers_name',
            'mothers_name', 'email', 'gender', 'date_of_birth', 'date_of_joining', 'mobile', 'marital_status',
            'emergency_mobile', 'driving_license', 'current_address', 'permanent_address', 'qualification',
            'experience', 'epf_no', 'basic_salary', 'contract_type', 'location', 'bank_account_name',
            'bank_account_no', 'bank_name', 'bank_brach', 'facebook', 'twitter', 'linkedin', 'instagram',
            'staff_photo', 'resume', 'joining_letter', 'other_document', 'custom_fields',
        ];

        $required = ['staff_no', 'role', 'first_name', 'last_name', 'department', 'designation', 'email', 'current_address', 'basic_salary'];
        $staffEdit = [
            'first_name', 'last_name', 'fathers_name', 'mothers_name', 'gender', 'date_of_birth', 'mobile',
            'current_address', 'permanent_address', 'facebook', 'twitter', 'linkedin', 'instagram', 'staff_photo',
        ];

        $now = now();
        $rows = [];
        foreach ($fields as $position => $name) {
            $rows[] = [
                'field_name' => $name,
                'label_name' => $name,
                'is_show' => 1,
                'active_status' => 1,
                'is_required' => in_array($name, $required, true) ? 1 : 0,
                'staff_edit' => in_array($name, $staffEdit, true) ? 1 : 0,
                'position' => $position + 1,
                'school_id' => $schoolId,
                'academic_id' => $academicId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('sm_staff_registration_fields')->insert($rows);
        $this->log('seeded ' . count($rows) . ' staff registration field(s)');

        return count($rows);
    }
}
