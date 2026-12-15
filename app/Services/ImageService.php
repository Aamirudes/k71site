<?php

namespace App\Services;

class ImageService
{
    /**
     * Get optimized image URL with dynamic WebP resizing and caching.
     */
    public static function url(?string $path, ?int $width = null): string
    {
        if (empty($path)) {
            return asset('images/product-placeholder.svg');
        }

        $trimmed = trim($path);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        // Clean leading slashes or storage/ prefix if present
        $cleanPath = ltrim(str_replace('\\', '/', $trimmed), '/');
        $cleanPath = preg_replace('#^storage/#', '', $cleanPath);
        $cleanPath = ltrim((string) $cleanPath, '/');

        if ($cleanPath === '') {
            return asset('images/product-placeholder.svg');
        }

        // If SVG or no width requested, return standard storage asset
        if (str_ends_with(strtolower($cleanPath), '.svg')) {
            return asset('storage/' . $cleanPath);
        }

        if ($width) {
            return url('/img-optimized/' . $width . '/' . $cleanPath) . '?v=2';
        }

        return asset('storage/' . $cleanPath);
    }
}
