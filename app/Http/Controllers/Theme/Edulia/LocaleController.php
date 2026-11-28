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
    public function change($locale)
    {
        $schoolId = app()->bound('school')
            ? app('school')->id
            : (Auth::check() ? Auth::user()->school_id : 1);

        $allowed = SmLanguage::where('school_id', $schoolId)
            ->where('language_universal', $locale)
            ->exists();

        if (!$allowed) {
            $allowed = Language::where('code', $locale)->exists();
        }

        if ($allowed) {
            Session::put('locale', $locale);

            $lang = Language::where('code', $locale)->first();
            Session::put('user_text_direction', $lang && (int) $lang->rtl === 1 ? 1 : 2);
            Cache::forget('translations');
        }

        return redirect()->back();
    }
}
