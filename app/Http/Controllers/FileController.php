<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * FileController - Menyajikan file gambar dari storage/uploads/{folder}/{filename}
 * secara aman dengan proteksi path traversal dan Content-Type yang valid.
 */
class FileController extends Controller
{
    private const ALLOWED_FOLDERS = ['kamar', 'ktp'];

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Menampilkan file dari storage/uploads/{folder}/{filename}
     */
    public function show(string $folder, string $filename): BinaryFileResponse
    {
        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            abort(404);
        }

        $safeFilename = basename($filename);
        if ($safeFilename === '' || $safeFilename !== $filename || str_contains($safeFilename, '..')) {
            abort(404);
        }

        $folderDir = storage_path('uploads' . DIRECTORY_SEPARATOR . $folder);
        $baseReal = realpath($folderDir);
        if ($baseReal === false) {
            abort(404);
        }

        $targetReal = realpath($baseReal . DIRECTORY_SEPARATOR . $safeFilename);
        if (
            $targetReal === false
            || !is_file($targetReal)
            || !str_starts_with($targetReal, $baseReal . DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo !== false ? finfo_file($finfo, $targetReal) : false;
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!is_string($mimeType) || !in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            abort(403);
        }

        return response()->file($targetReal, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
