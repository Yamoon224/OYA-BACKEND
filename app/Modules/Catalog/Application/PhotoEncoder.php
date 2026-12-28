<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

use App\Modules\Shared\Domain\DomainException;

/**
 * Checks the real type of an upload and re-encodes it, which drops metadata and anything hidden
 * in the file (spec section 9).
 */
final class PhotoEncoder
{
    private const MAX_SIDE = 1600;

    private const MAX_PIXELS = 40_000_000;

    /** @return string WebP bytes */
    public function encode(string $contents): string
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw new DomainException('invalid_image');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw new DomainException('invalid_image');
        }

        imagepalettetotruecolor($source);
        $ratio = min(1, self::MAX_SIDE / max($size[0], $size[1]));
        $image = $ratio < 1 ? imagescale($source, (int) round($size[0] * $ratio)) : $source;

        if ($image === false) {
            throw new DomainException('invalid_image');
        }

        ob_start();
        imagewebp($image, null, 82);

        return (string) ob_get_clean();
    }
}
