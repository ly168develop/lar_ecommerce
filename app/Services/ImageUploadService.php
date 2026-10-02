<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Media;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Safe image pipeline. The client's filename/extension/MIME are never trusted:
 * the file is sniffed, decoded and re-encoded with GD (which drops EXIF and any
 * appended payload), then stored under a random name.
 */
class ImageUploadService
{
    private const TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * @return string Disk-relative path of the stored image.
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, string $directory, bool $thumbnail = true): string
    {
        $info = @getimagesize($file->getRealPath());
        $type = $info[2] ?? null;

        if (! isset(self::TYPES[$type])) {
            throw ValidationException::withMessages(['image' => 'Tệp không phải ảnh JPG, PNG hoặc WebP hợp lệ.']);
        }

        if (((int) ($info[0] ?? 0)) * ((int) ($info[1] ?? 0)) > (int) config('shop.image.max_pixels')) {
            throw ValidationException::withMessages(['image' => 'Kích thước ảnh quá lớn.']);
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['image' => 'Không thể đọc tệp ảnh.']);
        }

        $extension = self::TYPES[$type];
        $disk = Storage::disk(config('shop.image_disk'));
        $path = trim($directory, '/').'/'.date('Y/m').'/'.Str::uuid().'.'.$extension;

        $main = $this->fit($image, (int) config('shop.image.max_dimension'));
        $disk->put($path, $this->encode($main, $extension), 'public');

        if ($thumbnail) {
            $thumb = $this->fit($image, (int) config('shop.image.thumb_width'));
            $disk->put(Media::thumbPath($path), $this->encode($thumb, $extension), 'public');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk(config('shop.image_disk'))->delete([$path, Media::thumbPath($path)]);
    }

    /** Downscale so the longest side is at most $max; never upscale. */
    private function fit(GdImage $image, int $max): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $max / max($width, $height));

        if ($scale === 1) {
            return $image;
        }

        $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        return $resized instanceof GdImage ? $resized : $image;
    }

    private function encode(GdImage $image, string $extension): string
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        match ($extension) {
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, (int) config('shop.image.quality')),
            default => imagejpeg($image, null, (int) config('shop.image.quality')),
        };

        return (string) ob_get_clean();
    }
}
