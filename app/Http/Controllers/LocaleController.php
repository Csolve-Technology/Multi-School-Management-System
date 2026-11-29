<?php

namespace App\Http\Controllers;

use App\SmLanguage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class LocaleController extends Controller
{
    /**
     * Switch public / session locale using the same SmLanguage list as the admin dashboard.
     */
    public function setLocale(Request $request, $locale)
    {
        $locale = strtolower(trim((string) $locale));
        $schoolId = function_exists('publicSiteSchoolId')
            ? publicSiteSchoolId()
            : (app()->bound('school') && app('school') ? (int) app('school')->id : 1);

        $language = SmLanguage::where('school_id', $schoolId)
            ->where('language_universal', $locale)
            ->first();

        if (!$language) {
            // Fallback: match any school so a valid admin language still works
            $language = SmLanguage::where('language_universal', $locale)->first();
        }

        if (!$language) {
            return redirect()->back();
        }

        $code = $language->language_universal;

        // Same session keys the admin language switcher uses
        session()->put('locale', $code);
        session()->put('user_language', $code);
        app()->setLocale($code);

        if (Auth::check()) {
            $user = Auth::user();
            $user->language = $code;
            $user->save();
        }

        // Clear forever-cached pagebuilder HTML so translated strings refresh
        try {
            $schoolKey = app()->bound('school') && app('school') ? app('school')->id : $schoolId;
            Cache::forget('pagebuilder__s' . $schoolKey . '__page_urls');
        } catch (\Throwable $e) {
            // ignore
        }

        return redirect()->back();
    }
}
