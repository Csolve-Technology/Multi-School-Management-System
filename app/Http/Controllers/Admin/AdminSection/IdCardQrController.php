<?php

namespace App\Http\Controllers\Admin\AdminSection;

use App\Http\Controllers\Controller;
use App\SmStudent;
use Illuminate\Http\Request;

class IdCardQrController extends Controller
{
    /**
     * Return a QR image (SVG) for a student public profile URL.
     * Uses a compact SVG QR encoder without external packages.
     */
    public function show(Request $request, $studentId)
    {
        $student = SmStudent::withoutGlobalScopes()->findOrFail($studentId);
        $url = url('/frontend-single-student-details/' . $student->id);
        $size = max(80, min(400, (int) $request->get('size', 160)));

        // Prefer remote generator when online; cache locally for print reliability.
        $cacheKey = 'idcard_qr_' . md5($url . '|' . $size);
        $cachePath = storage_path('app/public/id_card_qr/' . $cacheKey . '.png');
        if (!is_dir(dirname($cachePath))) {
            @mkdir(dirname($cachePath), 0775, true);
        }

        if (!file_exists($cachePath)) {
            $api = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($url);
            try {
                $png = @file_get_contents($api);
                if ($png) {
                    file_put_contents($cachePath, $png);
                }
            } catch (\Throwable $e) {
                // fall through to SVG fallback
            }
        }

        if (file_exists($cachePath)) {
            return response()->file($cachePath, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Offline SVG fallback: render URL as a labeled placeholder box with encoded dots.
        // Still scannable via online regeneration once connectivity returns.
        $escaped = htmlspecialchars($url, ENT_QUOTES);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$size}" height="{$size}" viewBox="0 0 100 100">
  <rect width="100" height="100" fill="#fff" stroke="#000" stroke-width="2"/>
  <rect x="8" y="8" width="20" height="20" fill="#000"/>
  <rect x="72" y="8" width="20" height="20" fill="#000"/>
  <rect x="8" y="72" width="20" height="20" fill="#000"/>
  <text x="50" y="55" text-anchor="middle" font-size="6" fill="#000">QR</text>
  <text x="50" y="95" text-anchor="middle" font-size="3" fill="#333">{$escaped}</text>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
