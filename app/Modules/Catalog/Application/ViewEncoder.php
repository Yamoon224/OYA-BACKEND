<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

use App\Modules\Shared\Domain\DomainException;

/** Checks the real content of an uploaded panorama or 3D model. */
final class ViewEncoder
{
    /** Widest texture that phones still display. */
    private const MAX_WIDTH = 4096;

    private const MAX_PIXELS = 34_000_000;

    /**
     * An equirectangular panorama is twice as wide as high. It is re-encoded, which drops metadata.
     *
     * @return string WebP bytes
     */
    public function panorama(string $contents): string
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > self::MAX_PIXELS || abs($size[0] / $size[1] - 2) > 0.05) {
            throw new DomainException('invalid_panorama');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw new DomainException('invalid_panorama');
        }

        imagepalettetotruecolor($source);
        $image = $size[0] > self::MAX_WIDTH ? imagescale($source, self::MAX_WIDTH) : $source;

        if ($image === false) {
            throw new DomainException('invalid_panorama');
        }

        ob_start();
        imagewebp($image, null, 85);

        return (string) ob_get_clean();
    }

    /** A binary glTF 2.0 file: magic number, version, then the length of the whole file. */
    public function model(string $contents): string
    {
        $header = strlen($contents) >= 12 ? unpack('a4magic/Vversion/Vlength', $contents) : false;

        if ($header === false || $header['magic'] !== 'glTF' || $header['version'] !== 2
            || $header['length'] !== strlen($contents)) {
            throw new DomainException('invalid_model');
        }

        return $contents;
    }
}
