<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Product and category photos uploaded from the admin panel. They live in storage/app/uploads
 * (not public/) and are served by MediaController at /media/<name>.webp.
 */
class Media
{
    public const MAX_BYTES = 8 * 1024 * 1024;

    public const MAX_PER_SAVE = 8;

    private const FILE_NAME = '/^[0-9a-f-]{36}\.webp$/';

    private const MAX_SIDE = 1600;

    public static function dir(): string
    {
        return storage_path('app/uploads');
    }

    public static function isUploadName(string $name): bool
    {
        return (bool) preg_match(self::FILE_NAME, $name);
    }

    /**
     * Re-encodes the photo as WebP (which also strips camera metadata), shrinks it to fit
     * 1600 px and returns its URL. Throws UploadError with a message for the admin.
     */
    public static function savePhoto(UploadedFile $file): string
    {
        $label = $file->getClientOriginalName();
        if ($file->getSize() > self::MAX_BYTES) {
            throw new UploadError("\"{$label}\" is larger than 8 MB.");
        }
        $info = @getimagesize($file->getRealPath());
        // Refuse huge images before decoding them, so a bad file cannot use up the memory.
        if (! $info || $info[0] * $info[1] > 50_000_000) {
            throw new UploadError("\"{$label}\" is not a photo we can read. Use JPG, PNG or WebP.");
        }
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $image) {
            throw new UploadError("\"{$label}\" is not a photo we can read. Use JPG, PNG or WebP.");
        }

        $image = self::applyOrientation($image, $file->getRealPath(), $info[2]);
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC);
            imagedestroy($image);
            $image = $resized;
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $name = Str::uuid()->toString().'.webp';
        if (! is_dir(self::dir())) {
            mkdir(self::dir(), 0755, true);
        }
        $saved = imagewebp($image, self::dir().DIRECTORY_SEPARATOR.$name, 84);
        imagedestroy($image);
        if (! $saved) {
            throw new RuntimeException('Could not write the photo.');
        }

        return "/media/{$name}";
    }

    /** Phone photos are often stored sideways with a rotation note; turn them upright. */
    private static function applyOrientation(\GdImage $image, string $path, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }
        $orientation = (@exif_read_data($path) ?: [])['Orientation'] ?? 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    /**
     * Gives a duplicated product its own copies of uploaded photos, so deleting one product never
     * removes the other's photos. Built-in /catalog images are shared as they are.
     */
    public static function copy(array $urls): array
    {
        return array_map(function ($url) {
            $name = is_string($url) && str_starts_with($url, '/media/') ? substr($url, strlen('/media/')) : null;
            $source = $name !== null && self::isUploadName($name) ? self::dir().DIRECTORY_SEPARATOR.$name : null;
            if (! $source || ! is_file($source)) {
                return $url;
            }
            $copy = Str::uuid()->toString().'.webp';
            if (! copy($source, self::dir().DIRECTORY_SEPARATOR.$copy)) {
                throw new RuntimeException('Could not copy a photo.');
            }

            return "/media/{$copy}";
        }, $urls);
    }

    /** Removes uploaded files that are no longer used. Built-in /catalog images are never touched. */
    public static function delete(array $urls): void
    {
        foreach ($urls as $url) {
            if (! is_string($url) || ! str_starts_with($url, '/media/')) {
                continue;
            }
            $name = substr($url, strlen('/media/'));
            if (self::isUploadName($name)) {
                @unlink(self::dir().DIRECTORY_SEPARATOR.$name);
            }
        }
    }
}
