<?php

namespace App\Core;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

/**
 * StorageService - Layanan manajemen file upload & penghapusan file secara aman
 * pada direktori storage/uploads/{subfolder}/.
 */
class StorageService
{
    public const MAX_FILE_SIZE = 2097152; // 2 MB dalam byte (2 * 1024 * 1024)

    /**
     * Daftar MIME type asli yang diizinkan beserta ekstensi output-nya.
     */
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Subdirektori yang diizinkan untuk mencegah path traversal.
     */
    private const ALLOWED_SUBDIRS = ['kamar', 'ktp'];

    private string $baseUploadDir;

    public function __construct(?string $baseUploadDir = null)
    {
        $this->baseUploadDir = rtrim(
            $baseUploadDir ?? (function_exists('storage_path') ? storage_path('uploads') : dirname(__DIR__, 2) . '/storage/uploads'),
            '/\\'
        );
    }

    /**
     * Memvalidasi dan menyimpan file gambar yang diupload ke storage/uploads/{subDir}/.
     *
     * @param array|UploadedFile $file Data file dari $_FILES atau Laravel UploadedFile
     * @param string $subDir Subdirektori tujuan ('kamar' atau 'ktp')
     * @return string Path relatif terhadap storage/uploads/ (contoh: 'kamar/a1b2c3d4.jpg')
     */
    public function store(array|UploadedFile $file, string $subDir): string
    {
        $subDir = trim($subDir, '/\\');
        if (!in_array($subDir, self::ALLOWED_SUBDIRS, true)) {
            throw new InvalidArgumentException('Subdirektori penyimpanan tidak valid.');
        }

        if ($file instanceof UploadedFile) {
            if (!$file->isValid()) {
                throw new RuntimeException('Proses upload file gagal atau file korup.');
            }
            $tmpPath = $file->getRealPath() ?: $file->getPathname();
            $fileSize = (int)$file->getSize();
            $isUploadedFileObject = true;
        } else {
            $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException($this->resolveUploadErrorMessage((int)$error));
            }
            $tmpPath = (string)($file['tmp_name'] ?? '');
            $fileSize = (int)($file['size'] ?? 0);
            $isUploadedFileObject = false;
        }

        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new InvalidArgumentException('File sementara tidak ditemukan.');
        }

        if ($fileSize <= 0) {
            $actualSize = filesize($tmpPath);
            $fileSize = $actualSize !== false ? $actualSize : 0;
        }

        if ($fileSize <= 0) {
            throw new InvalidArgumentException('Ukuran file tidak valid atau file kosong.');
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('Ukuran file melebihi batas maksimal 2 MB.');
        }

        $mimeType = $this->detectMimeType($tmpPath);
        if (!isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
            throw new InvalidArgumentException('Format file tidak didukung. Hanya gambar JPG, PNG, atau WEBP yang diizinkan.');
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $targetDir = $this->baseUploadDir . DIRECTORY_SEPARATOR . $subDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Gagal membuat direktori penyimpanan.');
        }

        $filename = bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if ($isUploadedFileObject) {
            /** @var UploadedFile $file */
            $file->move($targetDir, $filename);
        } elseif (is_uploaded_file($tmpPath)) {
            if (!move_uploaded_file($tmpPath, $destination)) {
                throw new RuntimeException('Gagal memindahkan file yang diupload.');
            }
        } else {
            if (!copy($tmpPath, $destination)) {
                throw new RuntimeException('Gagal menyalin file ke direktori penyimpanan.');
            }
        }

        return $subDir . '/' . $filename;
    }

    /**
     * Menghapus file lama dari storage/uploads/ secara aman.
     */
    public function delete(?string $relativePath): void
    {
        if ($relativePath === null) {
            return;
        }

        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return;
        }

        $parts = explode('/', $relativePath, 2);
        if (count($parts) !== 2 || !in_array($parts[0], self::ALLOWED_SUBDIRS, true)) {
            return;
        }

        $safeFilename = basename($parts[1]);
        if ($safeFilename === '' || $safeFilename !== $parts[1]) {
            return;
        }

        $baseReal = realpath($this->baseUploadDir);
        if ($baseReal === false) {
            return;
        }

        $fullPath = $baseReal . DIRECTORY_SEPARATOR . $parts[0] . DIRECTORY_SEPARATOR . $safeFilename;
        $targetReal = realpath($fullPath);

        if ($targetReal !== false && is_file($targetReal) && str_starts_with($targetReal, $baseReal . DIRECTORY_SEPARATOR)) {
            @unlink($targetReal);
        }
    }

    /**
     * Mendeteksi MIME type asli file menggunakan finfo_file.
     */
    private function detectMimeType(string $filePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('Ekstensi fileinfo tidak tersedia untuk validasi MIME type.');
        }

        try {
            $mime = finfo_file($finfo, $filePath);
            return is_string($mime) ? $mime : '';
        } finally {
            finfo_close($finfo);
        }
    }

    private function resolveUploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal 2 MB.',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih untuk diupload.',
            default => 'Terjadi kesalahan saat mengupload file.',
        };
    }
}
