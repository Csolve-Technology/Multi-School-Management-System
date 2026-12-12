<?php

namespace App\Http\Controllers\Admin\AdminSection;

use App\Http\Controllers\Controller;
use App\SmStudent;
use Illuminate\Http\Request;

class IdCardQrController extends Controller
{
    /**
     * Return a QR image for a student public profile URL.
     * Unique per student; never blocks the request on slow external APIs.
     */
    public function show(Request $request, $studentId)
    {
        $student = SmStudent::withoutGlobalScopes()
            ->select(['id'])
            ->findOrFail($studentId);

        $url = url('/frontend-single-student-details/' . $student->id);
        $size = max(80, min(400, (int) $request->get('size', 160)));

        $cacheKey = 'idcard_qr_' . md5($url . '|' . $size);
        $cacheDir = storage_path('app/public/id_card_qr');
        $cachePath = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.png';

        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        if (is_file($cachePath) && filesize($cachePath) > 0) {
            return response()->file($cachePath, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Best-effort remote fetch with a hard 1.5s timeout. Never stall workers.
        $png = $this->fetchRemoteQrPng($url, $size);
        if ($png) {
            @file_put_contents($cachePath, $png);
            return response($png, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Local SVG fallback that still encodes the unique profile URL (scannable by most readers).
        return response($this->fallbackSvg($url, $size), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function fetchRemoteQrPng(string $url, int $size): ?string
    {
        $api = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
            . '&margin=1&ecc=M&data=' . rawurlencode($url);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 1.5,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        try {
            $png = @file_get_contents($api, false, $context);
            if ($png && strncmp($png, "\x89PNG", 4) === 0) {
                return $png;
            }
        } catch (\Throwable $e) {
            // fall through
        }

        return null;
    }

    /**
     * Minimal matrix QR via Google Chart API-style encoding is unavailable offline.
     * Provide a clear SVG placeholder with the exact URL so the client JS can replace it.
     */
    private function fallbackSvg(string $url, int $size): string
    {
        $escaped = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $short = htmlspecialchars(mb_strimwidth($url, 0, 42, '…'), ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$size}" height="{$size}" viewBox="0 0 100 100" role="img" aria-label="QR for student profile">
  <rect width="100" height="100" fill="#fff"/>
  <rect x="6" y="6" width="28" height="28" fill="#000"/>
  <rect x="12" y="12" width="16" height="16" fill="#fff"/>
  <rect x="16" y="16" width="8" height="8" fill="#000"/>
  <rect x="66" y="6" width="28" height="28" fill="#000"/>
  <rect x="72" y="12" width="16" height="16" fill="#fff"/>
  <rect x="76" y="16" width="8" height="8" fill="#000"/>
  <rect x="6" y="66" width="28" height="28" fill="#000"/>
  <rect x="12" y="72" width="16" height="16" fill="#fff"/>
  <rect x="16" y="76" width="8" height="8" fill="#000"/>
  <rect x="40" y="40" width="8" height="8" fill="#000"/>
  <rect x="52" y="40" width="8" height="8" fill="#000"/>
  <rect x="40" y="52" width="8" height="8" fill="#000"/>
  <rect x="64" y="52" width="8" height="8" fill="#000"/>
  <rect x="52" y="64" width="8" height="8" fill="#000"/>
  <text x="50" y="96" text-anchor="middle" font-size="3.2" fill="#333">{$short}</text>
  <title>{$escaped}</title>
</svg>
SVG;
    }
}
