<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Modules\TwoFactorAuth\Entities\TwoFactorSetting;

// Override the package installer Admin Setup routes. The package copies live in
// gitignored vendor/, so these tracked routes keep cPanel git pull installs working.
Route::get('install/user', 'CityInstallController@user')->name('service.user');
Route::post('install/user', 'CityInstallController@postUser');

Route::get('resdg', function () {
    $gs = generalSetting();
        $gs->two_factor = 0 ;
        $gs->save();

        session()->forget('generalSetting');
        session()->put('generalSetting', $gs);

        $setting = TwoFactorSetting::where('school_id', Auth::user()->school_id)->first();
        $setting->via_sms =  0; 
        $setting->via_email = 0; 
        $setting->expired_time =   0; 
        $setting->for_student =  0; 
        $setting->for_parent =  0; 
        $setting->for_teacher =  0; 
        $setting->for_staff = 0;  
        $setting->for_admin = 0;  
        $setting->update();
        dd(13);
});

if (config('app.app_sync')) {
    Route::get('/', 'LandingController@index')->name('/');
}

if (config('education_bridge.enabled') === true) {
    Route::middleware(['auth', 'subdomain', '2fa', 'subscriptionAccessUrl', 'CheckDashboardMiddleware'])->group(function () {
        Route::get('education-inbox', 'CityBridgeController@index')->name('education-inbox');
        Route::post('education-inbox/{id}', 'CityBridgeController@respond')
            ->whereNumber('id')->name('education-inbox.school');
        // CityReadOnlyMiddleware permits office actions under /city, not on school routes.
        Route::post('city/education-inbox/{id}', 'CityBridgeController@respond')
            ->middleware('cityOffice')->whereNumber('id')->name('education-inbox.office');
    });
}

if (moduleStatusCheck('Saas')) {
    Route::group(['middleware' => ['subdomain'], 'domain' => '{subdomain}.' . config('app.short_url')], function ($routes) {
        require('tenant.php');
    });

    Route::group(['middleware' => ['subdomain'], 'domain' => '{subdomain}'], function ($routes) {
        require('tenant.php');
    });
}

Route::group(['middleware' => ['subdomain']], function ($routes) {
    require('tenant.php');
});

/**
 * Fallback for pagebuilder / optionbuilder media when public/storage symlink
 * is missing or blocked on cPanel. Static files still win when the link works
 * (RewriteCond %{REQUEST_FILENAME} !-f).
 */
Route::get('public/storage/{path}', function (string $path) {
    $path = str_replace('\\', '/', $path);
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
        abort(404);
    }

    $full = storage_path('app/public/' . $path);
    $realBase = realpath(storage_path('app/public'));
    $realFile = realpath($full);

    if ($realBase === false || $realFile === false || !str_starts_with($realFile, $realBase) || !is_file($realFile)) {
        abort(404);
    }

    return response()->file($realFile);
})->where('path', '.*')->name('city.public.storage');

Route::get('migrate', function () {
    if(Auth::check() && Auth::id() == 1){
        \Artisan::call('migrate', ['--force' => true]);
        \Brian2694\Toastr\Facades\Toastr::success('Migration run successfully');
        return redirect()->to(url('/admin-dashboard'));
    }
    abort(404);
});


Route::post('editor/upload-file', 'UploadFileController@upload_image');
