<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileOptimizerService
{
    protected const MAX_DIMENSION = 1600;
    protected const QUALITY = 80;

    /**
     * Validation rules for "other" employee documents (images compressed seamlessly, PDFs capped at 10MB).
     *
     * @return array<int, mixed>
     */
    public static function otherDocumentFileRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png,webp',
            'extensions:pdf,jpg,jpeg,png,webp',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }
                $mime = strtolower((string) $value->getMimeType());
                $ext = strtolower((string) ($value->getClientOriginalExtension() ?: $value->extension()));
                $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                if ($isImage) {
                    return;
                }
                if ($value->getSize() > 10 * 1024 * 1024) {
                    $fail('Ukuran file PDF maksimal 10 MB.');
                }
            },
        ];
    }

    /**
     * Optimize and store an uploaded file (Image -> compressed WebP, PDF -> optional Ghostscript ebook compression).
     *
     * @return array{path: string, mime_type: string, file_size: int, original_filename: string, compressed: bool}
     */
    public function optimizeAndStoreDocument(UploadedFile $file, string $directory, ?string $prefix = null): array
    {
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $isImage = str_starts_with($mime, 'image/') && ! str_contains($mime, 'svg');
        $isPdf = $mime === 'application/pdf' || $ext === 'pdf';

        $disk = Storage::disk('public');
        $cleanDir = trim($directory, '/');
        if (! $disk->exists($cleanDir)) {
            $disk->makeDirectory($cleanDir);
        }

        $baseName = ($prefix ? Str::slug($prefix) . '_' : '') . time() . '_' . Str::random(8);
        $compressed = false;

        if ($isImage && extension_loaded('gd')) {
            $outExt = function_exists('imagewebp') ? 'webp' : 'jpg';
            $filename = $baseName . '.' . $outExt;
            $targetPath = $disk->path($cleanDir . '/' . $filename);

            $this->compressImageToWebp($file->getRealPath(), $targetPath, $mime);
            $compressed = true;

            return [
                'path' => $cleanDir . '/' . $filename,
                'mime_type' => $outExt === 'webp' ? 'image/webp' : 'image/jpeg',
                'file_size' => (int) (@filesize($targetPath) ?: $file->getSize()),
                'original_filename' => $file->getClientOriginalName(),
                'compressed' => $compressed,
            ];
        }

        $extension = $ext ?: ($isPdf ? 'pdf' : 'bin');
        $filename = $baseName . '.' . $extension;
        $relativePath = $cleanDir . '/' . $filename;
        $file->storeAs($cleanDir, $filename, 'public');
        $fullPath = $disk->path($relativePath);

        if ($isPdf) {
            $compressed = $this->compressPdfInPlace($fullPath);
        }

        return [
            'path' => $relativePath,
            'mime_type' => $isPdf ? 'application/pdf' : ($file->getClientMimeType() ?: 'application/octet-stream'),
            'file_size' => (int) (@filesize($fullPath) ?: $file->getSize()),
            'original_filename' => $file->getClientOriginalName(),
            'compressed' => $compressed,
        ];
    }

    /**
     * Attempt lossless/ebook PDF compression using Ghostscript when available on the host.
     */
    public function compressPdfInPlace(string $absolutePath): bool
    {
        if (! is_file($absolutePath) || ! function_exists('exec')) {
            return false;
        }

        $origSize = @filesize($absolutePath);
        if (! $origSize || $origSize < 150 * 1024) {
            return false;
        }

        $gsBinary = $this->detectGhostscriptBinary();
        if (! $gsBinary) {
            return false;
        }

        $tempOut = $absolutePath . '.opt.pdf';
        $cmd = escapeshellarg($gsBinary)
            . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook'
            . ' -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($tempOut)
            . ' ' . escapeshellarg($absolutePath);

        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);

        if ($exitCode === 0 && is_file($tempOut)) {
            $newSize = @filesize($tempOut);
            if ($newSize && $newSize < $origSize * 0.95) {
                @rename($tempOut, $absolutePath);
                return true;
            }
            @unlink($tempOut);
        }

        return false;
    }

    protected function detectGhostscriptBinary(): ?string
    {
        foreach (['gs', 'gswin64c', 'gswin32c'] as $bin) {
            $probeCmd = DIRECTORY_SEPARATOR === '\\'
                ? 'where ' . escapeshellarg($bin) . ' 2>NUL'
                : 'command -v ' . escapeshellarg($bin) . ' 2>/dev/null';
            $lines = [];
            $code = 1;
            @exec($probeCmd, $lines, $code);
            if ($code === 0 && ! empty($lines[0])) {
                return trim($lines[0]);
            }
        }

        return null;
    }

    protected function compressImageToWebp(string $sourcePath, string $destPath, string $mime): void
    {
        $raw = file_get_contents($sourcePath);
        if ($raw === false) {
            throw new \RuntimeException('Gagal membaca file gambar sumber.');
        }

        $img = @imagecreatefromstring($raw);
        if (! $img) {
            copy($sourcePath, $destPath);
            return;
        }

        if (function_exists('exif_read_data') && ($mime === 'image/jpeg' || $mime === 'image/jpg')) {
            try {
                $exif = @exif_read_data($sourcePath);
                if (! empty($exif['Orientation'])) {
                    $img = match ($exif['Orientation']) {
                        3 => imagerotate($img, 180, 0),
                        6 => imagerotate($img, -90, 0),
                        8 => imagerotate($img, 90, 0),
                        default => $img,
                    };
                }
            } catch (\Throwable $e) {
            }
        }

        $origW = imagesx($img);
        $origH = imagesy($img);
        $scale = ($origW > self::MAX_DIMENSION || $origH > self::MAX_DIMENSION)
            ? min(self::MAX_DIMENSION / $origW, self::MAX_DIMENSION / $origH)
            : 1.0;

        $newW = max(1, (int) round($origW * $scale));
        $newH = max(1, (int) round($origH * $scale));
        $resized = imagecreatetruecolor($newW, $newH);

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
        imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
        imagealphablending($resized, true);

        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        if (function_exists('imagewebp')) {
            imagewebp($resized, $destPath, self::QUALITY);
        } else {
            imagejpeg($resized, $destPath, self::QUALITY);
        }

        imagedestroy($img);
        imagedestroy($resized);
    }
}
