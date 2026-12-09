<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Review photos are decoded and re-encoded to WebP (max 1600 px): EXIF/GPS and anything else hidden
 * in the original file are dropped (docs/03 §3.9, docs/08). Uses GD, already in the PHP image.
 */
class ImageStorage
{
    private const MAX_SIDE = 1600;

    /** @return string public URL */
    public function store(UploadedFile $file, string $directory): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof GdImage) {
            throw ValidationException::withMessages(['photos' => 'Não conseguimos ler uma das fotos. Envie JPG, PNG ou WebP.']);
        }
        $image = $this->upright($source, $file);

        $scale = min(1, self::MAX_SIDE / max(imagesx($image), imagesy($image)));
        if ($scale < 1) {
            $image = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale)) ?: $image;
        }

        ob_start();
        imagewebp($image, null, 82);
        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return Storage::disk('public')->url($path);
    }

    /** Phone photos are stored sideways with an EXIF rotation; apply it before EXIF is dropped. */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        $exif = $file->getMimeType() === 'image/jpeg' ? @exif_read_data($file->getRealPath()) : false;
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
