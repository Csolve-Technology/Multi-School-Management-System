<?php

namespace App\Http\Controllers;

use App\SmSchool;
use App\SmStaff;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CityInstallController extends Controller
{
    public function user()
    {
        $this->assertInstallInProgress();

        return view('school::install.user');
    }

    public function postUser(Request $request)
    {
        $this->assertInstallInProgress();

        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6|same:password_confirmation',
            'password_confirmation' => 'required',
        ]);

        @set_time_limit(0);
        @ini_set('max_execution_time', '-1');
        @ignore_user_abort(true);

        try {
            $this->runPendingMigrations();
            if (function_exists('ensureChatSettingsFile')) {
                ensureChatSettingsFile();
            }
            if (function_exists('ensureDefaultSettingAssets')) {
                ensureDefaultSettingAssets();
            }
            $this->makeAdmin($data['email'], $data['password']);

            if ($request->boolean('seed')) {
                Artisan::call('db:seed', ['--force' => true]);
            }

            $checksum = Storage::get('.temp_app_installed');
            Storage::put('.app_installed', $checksum);
            Storage::put('.user_email', $data['email']);
            Storage::put('.user_pass', $data['password']);
            Storage::delete('.temp_app_installed');

            return response()->json([
                'message' => __('school::install.done_msg'),
                'goto' => route('service.done'),
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error($e);
            throw ValidationException::withMessages([
                'message' => $e->getMessage() ?: 'Installation failed. Run php artisan migrate --force, then submit Admin Setup again.',
            ]);
        }
    }

    protected function assertInstallInProgress(): void
    {
        if (Storage::exists('.app_installed') && Storage::get('.app_installed')) {
            abort(404);
        }

        $temp = Storage::exists('.temp_app_installed') ? Storage::get('.temp_app_installed') : null;
        if (!$temp) {
            abort(404);
        }

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            abort(404);
        }
    }

    protected function runPendingMigrations(): void
    {
        $exitCode = Artisan::call('migrate', ['--force' => true]);
        if ($exitCode !== 0) {
            $output = trim(Artisan::output());
            throw ValidationException::withMessages([
                'message' => $output !== '' ? $output : 'Migration failed. Run php artisan migrate --force, then retry Admin Setup.',
            ]);
        }

        if (!Schema::hasTable('users') || !Schema::hasTable('sm_staffs') || !Schema::hasTable('sm_general_settings')) {
            throw ValidationException::withMessages([
                'message' => 'Database tables are incomplete. Run php artisan migrate --force, then retry Admin Setup.',
            ]);
        }
    }

    protected function makeAdmin(string $email, string $password): void
    {
        $user = User::withoutGlobalScopes()->find(1) ?: new User();
        $user->email = $email;
        $user->username = $email;
        $user->full_name = $user->full_name ?: 'System Administrator';
        $user->role_id = 1;
        $user->school_id = $user->school_id ?: 1;
        $user->is_administrator = 'yes';
        $user->password = Hash::make($password);
        $user->save();

        $staff = SmStaff::withoutGlobalScopes()->orderBy('id')->first() ?: new SmStaff();
        $staff->user_id = $user->id;
        $staff->first_name = 'System';
        $staff->last_name = 'Administrator';
        $staff->full_name = 'System Administrator';
        $staff->email = $email;
        $staff->role_id = 1;
        $staff->school_id = $staff->school_id ?: 1;
        $staff->save();

        $setting = DB::table('sm_general_settings')->orderBy('id')->first();
        if (!$setting) {
            throw ValidationException::withMessages([
                'message' => 'General settings row is missing. Run php artisan migrate --force, then retry Admin Setup.',
            ]);
        }

        DB::table('sm_general_settings')->where('id', $setting->id)->update([
            'email' => $email,
            'system_purchase_code' => Storage::exists('.access_code') ? Storage::get('.access_code') : ($setting->system_purchase_code ?? ''),
            'system_activated_date' => date('Y-m-d'),
            'system_domain' => url('/'),
            'updated_at' => now(),
        ]);

        $school = SmSchool::withoutGlobalScopes()->orderBy('id')->first();
        if ($school) {
            $school->email = $email;
            $school->save();
        }
    }
}
