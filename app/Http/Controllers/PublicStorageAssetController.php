<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicStorageAssetController extends Controller
{
    /**
     * Serve a file from the "public" storage disk directly, without
     * depending on the public/storage symlink. That symlink is easy
     * to lose - never created on a fresh clone, lost on a plain
     * file copy, or blocked by Windows permissions unless the
     * terminal is elevated or Developer Mode is on - and every
     * previous approach to showing company logos and product images
     * broke silently whenever it was missing.
     *
     * The "public" disk exists specifically to hold files meant to
     * be publicly reachable, so serving anything under it is safe;
     * the only real risk is directory traversal, guarded against
     * below.
     */
    public function show(string $path): StreamedResponse|Response
    {
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }
}
