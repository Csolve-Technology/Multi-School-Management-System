<?php

namespace App\Http\Controllers\Theme\Edulia;

use App\Language;
use App\SmLanguage;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    /**
     * Public language switcher — same SmLanguage / session keys as admin.
     */
    public function change($locale)
    {
        $locale = strtolower(trim((string) $locale));

        $schoolId = function_exists('publicSiteSchoolId')
            ? publicSiteSchoolId()
            : (app()->bound('school')
                ? (int) app('school')->id
                : (Auth::check() ? (int) Auth::user()->school_id : 1));

        $smLanguage = SmLanguage::where('school_id', $schoolId)
            ->where('language_universal', $locale)
            ->first();

        // School list first; otherwise any language known to the platform catalogue
        $allowed = (bool) $smLanguage;
        if (!$allowed) {
            $allowed = Language::where('code', $locale)->exists();
        }

        if (!$allowed) {
            return redirect()->back();
        }

        Session::put('locale', $locale);
        Session::put('user_language', $locale);

        $lang = Language::where('code', $locale)->first();
        Session::put('user_text_direction', $lang && (int) $lang->rtl === 1 ? 1 : 2);

        // Mirror admin behaviour for signed-in users
        if (Auth::check()) {
            $user = Auth::user();
            $user->language = $locale;
            if ($lang) {
                $user->lang_id = $lang->id;
            }
            $user->save();
        }

        Cache::forget('translations');

        try {
            $schoolKey = app()->bound('school') && app('school') ? app('school')->id : $schoolId;
            Cache::forget('pagebuilder__s' . $schoolKey . '__page_urls');
        } catch (\Throwable $e) {
            // ignore
        }

        return redirect()->back();
    }
}
