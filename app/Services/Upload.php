<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Handles validated file uploads into public/uploads/{folder}.
 */
class Upload
{
    private const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    private const DOC_TYPES = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    /**
     * @param array $file  Entry from $_FILES
     * @return string|null  Relative path stored under uploads/, or null on no file
     */
    public static function image(array $file, string $folder): ?string
    {
        return self::store($file, $folder, self::IMAGE_TYPES, 4 * 1024 * 1024);
    }

    public static function document(array $file, string $folder): ?string
    {
        return self::store($file, $folder, self::DOC_TYPES, 8 * 1024 * 1024);
    }

    /**
     * Store a base64 data URL (used for webcam captures).
     */
    public static function base64Image(?string $dataUrl, string $folder): ?string
    {
        if (!$dataUrl || !str_contains($dataUrl, 'base64,')) {
            return null;
        }
        [, $encoded] = explode('base64,', $dataUrl, 2);
        $binary = base64_decode($encoded, true);
        if ($binary === false) {
            return null;
        }
        $dir = self::ensureDir($folder);
        $name = $folder . '/' . self::randomName('jpg');
        file_put_contents(PUBLIC_PATH . '/uploads/' . $name, $binary);
        return $name;
    }

    private static function store(array $file, string $folder, array $allowed, int $maxSize): ?string
    {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('File upload failed (code ' . $file['error'] . ').');
        }
        if ($file['size'] > $maxSize) {
            throw new \RuntimeException('File is too large.');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new \RuntimeException('File type ".' . $ext . '" is not allowed.');
        }

        self::ensureDir($folder);
        $name = $folder . '/' . self::randomName($ext);
        $dest = PUBLIC_PATH . '/uploads/' . $name;

        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $dest)
            : rename($file['tmp_name'], $dest);

        if (!$moved) {
            throw new \RuntimeException('Could not save the uploaded file.');
        }
        return $name;
    }

    private static function ensureDir(string $folder): string
    {
        $dir = PUBLIC_PATH . '/uploads/' . $folder;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function randomName(string $ext): string
    {
        return date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    }
}
