<?php

declare(strict_types=1);

if (!function_exists('handle_file_upload')) {
    /**
     * Validate, store, and optionally optimize an uploaded file from $_FILES.
     *
     * @param array<string, mixed> $file Single file entry from $_FILES
     * @param array<int, string>|null $allowedExtensions Override default allowed types
     * @return array{
     *     filename: string,
     *     original_name: string,
     *     category: string,
     *     relative_path: string,
     *     full_path: string,
     *     url: string,
     *     mime_type: string,
     *     extension: string,
     *     size: int,
     *     width: int|null,
     *     height: int|null
     * }
     */
    function handle_file_upload(
        array $file,
        ?string $subDirectory = null,
        ?array $allowedExtensions = null,
        bool $optimizeImage = true
    ): array {
        if (!isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            throw new InvalidArgumentException('Invalid upload payload.');
        }

        $uploadError = (int) $file['error'];
        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new RuntimeException(upload_error_message($uploadError));
        }

        $tmpPath = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new RuntimeException('Uploaded file could not be verified.');
        }

        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $uploadConfig = $appConfig['upload'];
        $maxSize = (int) $uploadConfig['max_size'];
        $allowed = array_map('strtolower', $allowedExtensions ?? $uploadConfig['allowed_types']);

        $size = (int) $file['size'];
        if ($size <= 0 || $size > $maxSize) {
            throw new InvalidArgumentException(sprintf(
                'File size must be between 1 byte and %d bytes.',
                $maxSize
            ));
        }

        $originalName = basename((string) $file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, $allowed, true)) {
            throw new InvalidArgumentException(sprintf(
                'File type "%s" is not allowed.',
                $extension ?: 'unknown'
            ));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string) $finfo->file($tmpPath);
        if (!is_allowed_mime_for_extension($extension, $mimeType)) {
            throw new InvalidArgumentException(sprintf(
                'File MIME type "%s" does not match extension ".%s".',
                $mimeType,
                $extension
            ));
        }

        $category = resolve_upload_category($extension);
        $targetFolder = $subDirectory !== null
            ? trim(preg_replace('/[^A-Za-z0-9_\/-]/', '', $subDirectory) ?? '', '/')
            : $category;

        $uploadsRoot = $appConfig['paths']['uploads'];
        $destinationDir = $uploadsRoot . '/' . $targetFolder;
        if (!is_dir($destinationDir) && !mkdir($destinationDir, 0755, true) && !is_dir($destinationDir)) {
            throw new RuntimeException('Unable to create upload destination directory.');
        }

        $safeFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destinationPath = $destinationDir . '/' . $safeFilename;

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $destinationPath)
            : rename($tmpPath, $destinationPath);

        if (!$moved) {
            throw new RuntimeException('Failed to move uploaded file.');
        }

        @chmod($destinationPath, 0644);

        $width = null;
        $height = null;

        if ($category === 'images' && $optimizeImage) {
            $dimensions = optimize_uploaded_image(
                $destinationPath,
                $extension,
                (int) ($uploadConfig['image_max_width'] ?? 1920),
                (int) ($uploadConfig['image_max_height'] ?? 1080),
                (int) ($uploadConfig['image_quality'] ?? 82)
            );
            $width = $dimensions['width'];
            $height = $dimensions['height'];
        } elseif ($category === 'images') {
            $info = @getimagesize($destinationPath);
            if (is_array($info)) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
        }

        $finalSize = filesize($destinationPath) ?: $size;
        $relativePath = 'storage/uploads/' . $targetFolder . '/' . $safeFilename;

        return [
            'filename' => $safeFilename,
            'original_name' => $originalName,
            'category' => $category,
            'relative_path' => $relativePath,
            'full_path' => $destinationPath,
            'url' => rtrim((string) $appConfig['url'], '/') . '/' . $relativePath,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size' => (int) $finalSize,
            'width' => $width,
            'height' => $height,
        ];
    }
}

if (!function_exists('optimize_uploaded_image')) {
    /**
     * Resize oversized images proportionally and re-encode to strip metadata and reduce weight.
     *
     * @return array{width: int|null, height: int|null}
     */
    function optimize_uploaded_image(
        string $filePath,
        string $extension,
        int $maxWidth = 1920,
        int $maxHeight = 1080,
        int $quality = 82
    ): array {
        $info = @getimagesize($filePath);
        if (!is_array($info)) {
            return ['width' => null, 'height' => null];
        }

        $origWidth = (int) $info[0];
        $origHeight = (int) $info[1];

        if (!extension_loaded('gd')) {
            return ['width' => $origWidth, 'height' => $origHeight];
        }

        // Preserve animated GIFs without flattening frames
        if ($extension === 'gif') {
            return ['width' => $origWidth, 'height' => $origHeight];
        }

        $sourceImage = match ($extension) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($filePath),
            'png' => @imagecreatefrompng($filePath),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
            default => false,
        };

        if ($sourceImage === false) {
            return ['width' => $origWidth, 'height' => $origHeight];
        }

        $targetWidth = $origWidth;
        $targetHeight = $origHeight;

        if ($origWidth > $maxWidth || $origHeight > $maxHeight) {
            $ratio = min($maxWidth / $origWidth, $maxHeight / $origHeight);
            $targetWidth = max(1, (int) round($origWidth * $ratio));
            $targetHeight = max(1, (int) round($origHeight * $ratio));
        }

        $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($targetImage === false) {
            imagedestroy($sourceImage);
            return ['width' => $origWidth, 'height' => $origHeight];
        }

        if (in_array($extension, ['png', 'webp'], true)) {
            imagealphablending($targetImage, false);
            imagesavealpha($targetImage, true);
            $transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $transparent);
            }
        }

        imagecopyresampled(
            $targetImage,
            $sourceImage,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $origWidth,
            $origHeight
        );

        match ($extension) {
            'jpg', 'jpeg' => imagejpeg($targetImage, $filePath, max(10, min(100, $quality))),
            'png' => imagepng($targetImage, $filePath, 6),
            'webp' => function_exists('imagewebp') ? imagewebp($targetImage, $filePath, max(10, min(100, $quality))) : false,
            default => false,
        };

        imagedestroy($sourceImage);
        imagedestroy($targetImage);

        return ['width' => $targetWidth, 'height' => $targetHeight];
    }
}

if (!function_exists('delete_uploaded_file')) {
    /**
     * Safely delete a file inside backend/storage/uploads without allowing path traversal.
     */
    function delete_uploaded_file(string $relativePath): bool
    {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $uploadsRoot = realpath($appConfig['paths']['uploads']);
        if ($uploadsRoot === false) {
            return false;
        }

        $normalized = ltrim(str_replace(['\\', '../', '..\\'], ['/', '', ''], $relativePath), '/');
        if (str_starts_with($normalized, 'storage/uploads/')) {
            $normalized = substr($normalized, strlen('storage/uploads/'));
        }

        $target = realpath($uploadsRoot . '/' . $normalized);
        if ($target === false || !str_starts_with($target, $uploadsRoot) || !is_file($target)) {
            return false;
        }

        return @unlink($target);
    }
}

if (!function_exists('resolve_upload_category')) {
    function resolve_upload_category(string $extension): string
    {
        return match ($extension) {
            'jpg', 'jpeg', 'png', 'gif', 'webp' => 'images',
            'mp4', 'mov', 'webm' => 'videos',
            default => 'documents',
        };
    }
}

if (!function_exists('is_allowed_mime_for_extension')) {
    function is_allowed_mime_for_extension(string $extension, string $mimeType): bool
    {
        $map = [
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'mp4' => ['video/mp4', 'application/mp4'],
            'pdf' => ['application/pdf'],
        ];

        $allowed = $map[$extension] ?? [];
        return in_array($mimeType, $allowed, true);
    }
}

if (!function_exists('upload_error_message')) {
    function upload_error_message(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds the maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write uploaded file to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
            default => 'Unknown file upload error.',
        };
    }
}
