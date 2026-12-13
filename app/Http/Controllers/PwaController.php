<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $appName = trim((string) setting('app_name', 'SANS HRD')) ?: 'SANS HRD';
        $unitName = trim((string) setting('unit_name', 'Yayasan Pendidikan Anak Saleh'));
        $rawSource = $this->resolveConfiguredIconPath();
        $ver = substr(md5($appName . '|' . ($rawSource ?? '')), 0, 10);

        $icons = [
            [
                'src' => "/pwa-icon/192?v={$ver}",
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/pwa-icon/512?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/pwa-icon/512?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];

        $themeParam = request()->query('theme');
        $cookieTheme = $_COOKIE['saans_theme'] ?? null;
        $isLight = ($themeParam === 'light') || ($themeParam === null && $cookieTheme === 'light');
        $isDark = ! $isLight;

        return response()->json([
            'id' => '/',
            'name' => $appName,
            'short_name' => $appName,
            'description' => "Sistem Informasi Manajemen Kepegawaian & SDM {$unitName}",
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $isDark ? '#0c0e12' : '#ffffff',
            'theme_color' => $isDark ? '#0c0e12' : '#009846',
            'orientation' => 'any',
            'categories' => ['education', 'productivity', 'business'],
            'icons' => $icons,
        ], 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function icon(int $size): Response|BinaryFileResponse
    {
        $sourceRel = $this->resolveConfiguredIconPath();
        $sourcePath = $sourceRel ? $this->resolveLocalFile($sourceRel) : null;

        if (! $sourcePath || ! is_file($sourcePath)) {
            $fallback = public_path('icons/icon-192x192.png');
            if (is_file($fallback)) {
                if (extension_loaded('gd')) {
                    $png = $this->resizeToSquarePng($fallback, $size);
                    if ($png !== null) {
                        return response($png, 200, [
                            'Content-Type' => 'image/png',
                            'Cache-Control' => 'public, max-age=3600',
                        ]);
                    }
                }
                return response()->file($fallback, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
            abort(404);
        }

        $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        if ($ext === 'svg') {
            return response()->file($sourcePath, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        if (extension_loaded('gd') && $ext !== 'ico') {
            $png = $this->resizeToSquarePng($sourcePath, $size);
            if ($png !== null) {
                return response($png, 200, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
        }

        return response()->file($sourcePath, [
            'Content-Type' => match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
                default => 'image/png',
            },
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    protected function resolveConfiguredIconPath(): ?string
    {
        $favicon = trim((string) setting('app_favicon', ''));
        if ($favicon !== '' && $this->resolveLocalFile($favicon)) {
            return $favicon;
        }

        $logo = trim((string) setting('app_logo', ''));
        if ($logo !== '' && $this->resolveLocalFile($logo)) {
            return $logo;
        }

        return $favicon !== '' ? $favicon : ($logo !== '' ? $logo : null);
    }

    protected function resolveLocalFile(string $path): ?string
    {
        $clean = ltrim(strtok($path, '?') ?: $path, '/');
        if ($clean === '' || preg_match('#^https?://#i', $clean)) {
            return null;
        }

        $rel = str_starts_with($clean, 'storage/')
            ? substr($clean, strlen('storage/'))
            : $clean;

        $storageCandidate = storage_path('app/public/' . $rel);
        if (is_file($storageCandidate)) {
            return $storageCandidate;
        }

        $publicCandidate = public_path($clean);

        return is_file($publicCandidate) ? $publicCandidate : null;
    }

    protected function resizeToSquarePng(string $path, int $size): ?string
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return null;
        }

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);

        $scale = min($size / $srcW, $size / $srcH);
        $drawW = max(1, (int) round($srcW * $scale));
        $drawH = max(1, (int) round($srcH * $scale));
        $dstX = (int) floor(($size - $drawW) / 2);
        $dstY = (int) floor(($size - $drawH) / 2);

        imagecopyresampled($dst, $src, $dstX, $dstY, 0, 0, $drawW, $drawH, $srcW, $srcH);

        ob_start();
        imagepng($dst, null, 6);
        $binary = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return is_string($binary) && $binary !== '' ? $binary : null;
    }
}
