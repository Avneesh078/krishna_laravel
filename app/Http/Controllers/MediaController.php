<?php

namespace App\Http\Controllers;

use App\Services\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serves photos uploaded from the admin panel. File names are random and never reused. */
class MediaController extends Controller
{
    public function show(string $file): BinaryFileResponse
    {
        $path = Media::dir().DIRECTORY_SEPARATOR.$file;
        abort_unless(Media::isUploadName($file) && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
