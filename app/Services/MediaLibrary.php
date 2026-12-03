<?php

namespace App\Services;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores uploads after checking them against config('engine.media'): the
 * real MIME type (read from the file, not the browser's claim) decides the
 * media type, and each type has its own size limit.
 */
class MediaLibrary
{
    /**
     * @param  list<MediaType>|null  $allowed  restrict to these types (null = any configured type)
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, ?User $uploader = null, ?array $allowed = null, ?string $disk = null, string $field = 'file'): Media
    {
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $type = $this->detectType($mime, strtolower($file->getClientOriginalExtension()));

        if ($type === null || ($allowed !== null && ! in_array($type, $allowed, true))) {
            throw ValidationException::withMessages([$field => __('validation.mimetypes', ['attribute' => $field, 'values' => $this->describe($allowed)])]);
        }

        $maxKb = config("engine.media.types.{$type->value}.max_kb");
        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([$field => __('validation.max.file', ['attribute' => $field, 'max' => $maxKb])]);
        }

        $disk ??= config('engine.media.disk');
        $extension = $file->guessExtension() ?: strtolower($file->getClientOriginalExtension());
        $directory = $type->value.'/'.now()->format('Y/m');
        $name = Str::uuid().'.'.$extension;

        $resized = $type === MediaType::Image ? $this->downscale($file->getRealPath(), $mime) : null;
        try {
            $source = $resized ?? $file->getRealPath();
            $path = $resized
                ? Storage::disk($disk)->putFileAs($directory, new File($resized), $name)
                : $file->storeAs($directory, $name, $disk);
            $size = filesize($source) ?: $file->getSize();
            [$width, $height] = $type === MediaType::Image ? (@getimagesize($source) ?: [null, null]) : [null, null];
        } finally {
            if ($resized) {
                @unlink($resized);
            }
        }

        return Media::query()->create([
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $mime,
            'size' => $size,
            'type' => $type,
            'width' => $width,
            'height' => $height,
            'uploaded_by' => $uploader?->id,
        ]);
    }

    /**
     * A scaled-down copy (temporary file) of a photo larger than
     * engine.media.max_image_dimension, or null to keep the original:
     * small images, GIF/AVIF (animation, support), no GD, not enough memory,
     * or a rotated JPEG whose orientation cannot be read.
     */
    private function downscale(string $path, string $mime): ?string
    {
        $max = config('engine.media.max_image_dimension');
        if (! $max || ! extension_loaded('gd') || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        [$width, $height] = @getimagesize($path) ?: [0, 0];
        if ($width === 0 || max($width, $height) <= $max || ! $this->fitsInMemory($width * $height)) {
            return null;
        }

        $orientation = 1;
        if ($mime === 'image/jpeg') {
            if (! function_exists('exif_read_data')) {
                return null; // the photo might be rotated by its EXIF data, which re-encoding would drop
            }
            $exif = @exif_read_data($path);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
        };
        if (! $image) {
            return null; // e.g. animated WebP
        }

        $scale = $max / max($width, $height);
        $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);
        imagedestroy($image);
        if (! $resized) {
            return null;
        }

        $resized = match ($orientation) {
            3 => imagerotate($resized, 180, 0),
            6 => imagerotate($resized, -90, 0),
            8 => imagerotate($resized, 90, 0),
            default => $resized,
        };

        $target = tempnam(sys_get_temp_dir(), 'media');
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $written = match ($mime) {
            'image/jpeg' => imagejpeg($resized, $target, 82),
            'image/png' => imagepng($resized, $target, 9),
            'image/webp' => imagewebp($resized, $target, 82),
        };
        imagedestroy($resized);

        if (! $written) {
            @unlink($target);

            return null;
        }

        return $target;
    }

    /** Decoding needs about 5 bytes per pixel, twice (source and copy). */
    private function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity(ini_get('memory_limit') ?: '-1');

        return $limit <= 0 || memory_get_usage() + $pixels * 10 < $limit;
    }

    public function detectType(string $mime, string $extension = ''): ?MediaType
    {
        foreach (config('engine.media.types') as $type => $rules) {
            if (! in_array($mime, $rules['mimes'], true)) {
                continue;
            }

            // Generic MIME types (e.g. octet-stream for .glb) also need a matching extension.
            if (isset($rules['extensions']) && ! in_array($extension, $rules['extensions'], true)) {
                continue;
            }

            return MediaType::from($type);
        }

        return null;
    }

    /**
     * @param  list<MediaType>|null  $types
     */
    private function describe(?array $types): string
    {
        $types ??= MediaType::cases();

        return collect($types)->map(fn (MediaType $type) => $type->value)->implode(', ');
    }
}
