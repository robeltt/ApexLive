<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Core\ValidationException;
use finfo;
use GdImage;
use RuntimeException;

class RiderPhotoService
{
    private const FIELD = 'photo';
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_SOURCE_PIXELS = 6000;
    private const SIZE = 400;
    private const WEBP_QUALITY = 82;
    private const ALLOWED = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    public function __construct(private string $directory, private string $publicPrefix)
    {
    }

    public function store(?array $file, int $requestBytes): string
    {
        $mime = $this->check($file, $requestBytes);
        $source = $this->open($file['tmp_name'], $mime);
        $square = $this->squareThumbnail($source);

        $name = bin2hex(random_bytes(16)) . '.webp';
        $this->ensureDirectory();
        if (!imagewebp($square, $this->directory . '/' . $name, self::WEBP_QUALITY)) {
            throw new RuntimeException('Could not write the rider photo.');
        }

        return $this->publicPrefix . '/' . $name;
    }

    public function remove(?string $publicPath): void
    {
        if ($publicPath === null || !str_starts_with($publicPath, $this->publicPrefix . '/')) {
            return;
        }

        $file = $this->directory . '/' . basename($publicPath);
        if (is_file($file)) {
            unlink($file);
        }
    }

    private function check(?array $file, int $requestBytes): string
    {
        if ($file === null && $requestBytes > self::MAX_BYTES) {
            throw new ValidationException([self::FIELD => 'The image must be 2 MB or smaller.']);
        }
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException([self::FIELD => 'Choose an image to upload.']);
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException([self::FIELD => 'The image must be 2 MB or smaller.']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new HttpException(400, 'The upload did not complete. Please try again.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new ValidationException([self::FIELD => 'The image must be 2 MB or smaller.']);
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime]) || !in_array($extension, self::ALLOWED[$mime], true)) {
            throw new ValidationException([self::FIELD => 'Only JPG, PNG or WebP images are allowed.']);
        }

        $size = getimagesize($file['tmp_name']);
        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw new ValidationException([self::FIELD => 'This file is not a readable image.']);
        }
        if ($size[0] > self::MAX_SOURCE_PIXELS || $size[1] > self::MAX_SOURCE_PIXELS) {
            throw new ValidationException([self::FIELD => 'The image can be at most 6000 x 6000 pixels.']);
        }

        return $mime;
    }

    private function open(string $path, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
        };

        if (!$image instanceof GdImage) {
            throw new ValidationException([self::FIELD => 'This file is not a readable image.']);
        }

        return $image;
    }

    private function squareThumbnail(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $x = intdiv($width - $side, 2);
        $y = intdiv($height - $side, 2);

        $target = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, $x, $y, self::SIZE, self::SIZE, $side, $side);

        return $target;
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Could not create the photo folder.');
        }
    }
}
