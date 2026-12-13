<?php

namespace Ganadev\FileManager\Services;

use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;

class ImageProcessor
{
    private ImageManager $manager;

    public function __construct()
    {
        $driver = config('file-manager.image_driver', 'gd');
        $driverInstance = match ($driver) {
            'imagick' => new ImagickDriver,
            default => new GdDriver,
        };

        $this->manager = new ImageManager($driverInstance);
    }

    /**
     * Re-encode raster image contents according to the given options.
     */
    public function optimize(string $contents, string $mime, array $options = []): string
    {
        $image = method_exists($this->manager, 'decode')
            ? $this->manager->decode($contents)
            : $this->manager->read($contents);

        $maxWidth = $this->dimension($options['max_width'] ?? null);
        $maxHeight = $this->dimension($options['max_height'] ?? null);

        if ($maxWidth || $maxHeight) {
            $image->scaleDown($maxWidth, $maxHeight);
        }

        $format = $options['format'] ?? null;
        $targetMime = $this->outputMimeType($mime, is_string($format) ? $format : null);
        $quality = $this->quality($options['quality'] ?? 82);

        $encoded = match ($targetMime) {
            'image/jpeg' => $this->encode($image, $targetMime, [
                'progressive' => (bool) ($options['progressive'] ?? true),
                'quality' => $quality,
            ]),
            'image/webp', 'image/avif' => $this->encode($image, $targetMime, ['quality' => $quality]),
            default => $this->encode($image, $targetMime),
        };

        return (string) $encoded;
    }

    public function outputMimeType(string $mimeType, ?string $format = null): string
    {
        if (is_string($format) && $format !== '') {
            return match (strtolower($format)) {
                'jpg', 'jpeg', 'image/jpeg' => 'image/jpeg',
                'png', 'image/png' => 'image/png',
                'webp', 'image/webp' => 'image/webp',
                'avif', 'image/avif' => 'image/avif',
                'gif', 'image/gif' => 'image/gif',
                default => $mimeType,
            };
        }

        return $mimeType;
    }

    private function encode($image, string $mimeType, array $options = []): mixed
    {
        if (method_exists($image, 'encodeUsingMediaType')) {
            return $image->encodeUsingMediaType($mimeType, ...$options);
        }

        return $image->encodeByMediaType($mimeType, ...$options);
    }

    private function dimension($value): ?int
    {
        $value = (int) $value;

        return $value > 0 ? $value : null;
    }

    private function quality($value): int
    {
        if (! is_numeric($value)) {
            return 82;
        }

        return max(0, min(100, (int) $value));
    }
}
