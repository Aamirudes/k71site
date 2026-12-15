<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ImageOptimizerController extends Controller
{
    /**
     * Dynamically optimize and resize public storage images to modern WebP format.
     */
    public function render(Request $request, $width, $path)
    {
        $width = min(max((int) $width, 32), 1600);
        $decoded = rawurldecode((string) $path);
        $normalized = ltrim(str_replace('\\', '/', $decoded), '/');
        $normalized = preg_replace('#^storage/#', '', $normalized);
        $normalized = ltrim((string) $normalized, '/');

        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..') || preg_match('#(^|/)\.#', $normalized)) {
            abort(404);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'];
        $fullOriginalPath = $this->resolveExistingImageFile($normalized);

        if (!$fullOriginalPath) {
            $placeholder = public_path('images/product-placeholder.svg');
            if (is_file($placeholder)) {
                return response()->file($placeholder, [
                    'Content-Type' => 'image/svg+xml',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                ]);
            }
            return response('Image not found', 404);
        }

        $extension = strtolower(pathinfo($fullOriginalPath, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            abort(404);
        }

        // SVG files are vectors, serve directly
        if ($extension === 'svg') {
            return response()->file($fullOriginalPath, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        // Resolve writable cache directory (storage/app/public/cache -> system temp fallback)
        $cacheDir = storage_path('app/public/cache/' . $width);
        if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0755, true)) {
            $cacheDir = sys_get_temp_dir() . '/k71_img_cache/' . $width;
            @mkdir($cacheDir, 0755, true);
        }

        $fileHash = md5($normalized . '_' . (@filemtime($fullOriginalPath) ?: 0) . '_' . $width);
        $cacheFile = rtrim($cacheDir, '/\\') . DIRECTORY_SEPARATOR . $fileHash . '.webp';

        if (is_file($cacheFile) && filesize($cacheFile) > 0) {
            return response()->file($cacheFile, [
                'Content-Type' => 'image/webp',
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'Expires' => gmdate('D, d M Y H:i:s \G\M\T', time() + 31536000),
            ]);
        }

        // Generate optimized WebP when GD supports WebP (AVIF/GIF fall back cleanly to original)
        $optimized = $this->createWebp($fullOriginalPath, $cacheFile, $width);

        if ($optimized && is_file($cacheFile) && filesize($cacheFile) > 0) {
            return response()->file($cacheFile, [
                'Content-Type' => 'image/webp',
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'Expires' => gmdate('D, d M Y H:i:s \G\M\T', time() + 31536000),
            ]);
        }

        // Reliable fallback: serve original image file directly with proper content type
        return response()->file($fullOriginalPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Resolve physical image file across Laravel storage, public/storage, docroot storage/, and public/images.
     */
    private function resolveExistingImageFile(string $normalized): ?string
    {
        $relImagesPath = str_starts_with($normalized, 'images/') ? substr($normalized, 7) : $normalized;

        $candidates = [
            ['root' => storage_path('app/public'), 'rel' => $normalized],
            ['root' => public_path('storage'), 'rel' => $normalized],
            ['root' => base_path('storage'), 'rel' => $normalized],
            ['root' => public_path('images'), 'rel' => $relImagesPath],
        ];

        if (str_starts_with($normalized, 'uploads/')) {
            $candidates[] = ['root' => public_path('uploads'), 'rel' => substr($normalized, 8)];
            $candidates[] = ['root' => base_path('uploads'), 'rel' => substr($normalized, 8)];
        }

        foreach ($candidates as $entry) {
            $root = @realpath($entry['root']);
            if (!$root || !is_dir($root)) {
                continue;
            }
            $rel = ltrim(str_replace('/', DIRECTORY_SEPARATOR, $entry['rel']), DIRECTORY_SEPARATOR);
            if ($rel === '') {
                continue;
            }
            $candidate = @realpath($root . DIRECTORY_SEPARATOR . $rel);
            if ($candidate && is_file($candidate) && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) {
                return $candidate;
            }
        }

        return null;
    }

    private function createWebp(string $sourcePath, string $destinationPath, int $targetWidth): bool
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            return false;
        }

        $content = @file_get_contents($sourcePath);
        if (!$content) {
            return false;
        }

        $srcImage = @imagecreatefromstring($content);
        if (!$srcImage) {
            return false;
        }

        $origWidth = imagesx($srcImage);
        $origHeight = imagesy($srcImage);

        if ($origWidth <= 0 || $origHeight <= 0) {
            imagedestroy($srcImage);
            return false;
        }

        $targetWidth = min($targetWidth, $origWidth);
        $targetHeight = max(1, (int) round(($origHeight / $origWidth) * $targetWidth));

        $dstImage = imagecreatetruecolor($targetWidth, $targetHeight);

        imagealphablending($dstImage, false);
        imagesavealpha($dstImage, true);
        $transparent = imagecolorallocatealpha($dstImage, 255, 255, 255, 127);
        imagefilledrectangle($dstImage, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight);

        $success = @imagewebp($dstImage, $destinationPath, 78);

        imagedestroy($srcImage);
        imagedestroy($dstImage);

        return (bool) $success;
    }
}
