<?php

declare(strict_types=1);

namespace Contenir\Asset\Mezzio\Service;

use Contenir\Storage\ImageMeta;
use Contenir\Storage\Variant;
use Contenir\Storage\VariantFit;

use function array_column;
use function array_map;
use function in_array;
use function max;
use function min;
use function round;

/**
 * The rungs of a variant ladder that a source can fill, each with the width
 * its srcset descriptor should state.
 *
 * Rungs that would enlarge the source are left out: for a `contain` box that
 * is one larger than the source on every side it sets, for `cover` and `fill`
 * one larger on either. The first such rung stays, described at the source
 * width, so the full resolution is on offer when the source falls between two
 * rungs; if every rung is too large it is the only candidate. A `contain`
 * rung is described by the width it really produces. An unknown or empty
 * source size keeps every rung as declared.
 *
 * @internal
 */
final class SrcsetLadder
{
    /**
     * @param list<Variant> $variants
     *
     * @return list<array{string, int}> Variant name and descriptor width.
     */
    public static function candidates(array $variants, ?ImageMeta $source): array
    {
        if (null === $source || $source->width <= 0 || $source->height <= 0) {
            return array_map(static fn(Variant $variant): array => [$variant->name, $variant->width], $variants);
        }

        $sourceWidth  = $source->width;
        $sourceHeight = $source->height;
        $entries      = [];
        $oversize     = null;
        foreach ($variants as $variant) {
            if (self::exceeds($variant, $sourceWidth, $sourceHeight)) {
                $oversize ??= $variant;

                continue;
            }
            $entries[] = [$variant->name, self::outputWidth($variant, $sourceWidth, $sourceHeight)];
        }

        if (null !== $oversize && ! in_array($sourceWidth, array_column($entries, 1), strict: true)) {
            $entries[] = [$oversize->name, $sourceWidth];
        }

        return $entries;
    }

    /**
     * How far a `contain` box scales the source: the smallest ratio of the
     * sides the box sets, so over 1 only when every one is larger. A box that
     * sets no side leaves the source as it is.
     */
    private static function containScale(Variant $variant, int $sourceWidth, int $sourceHeight): float
    {
        $ratios = [];
        if ($variant->width > 0) {
            $ratios[] = $variant->width / $sourceWidth;
        }
        if ($variant->height > 0) {
            $ratios[] = $variant->height / $sourceHeight;
        }

        return [] === $ratios ? 1.0 : min($ratios);
    }

    /**
     * Whether the variant's box would enlarge a source of this size. A side
     * of 0 is not set and takes no part.
     */
    private static function exceeds(Variant $variant, int $sourceWidth, int $sourceHeight): bool
    {
        if (VariantFit::Contain === $variant->fit) {
            return self::containScale($variant, $sourceWidth, $sourceHeight) > 1.0;
        }

        return $variant->width > $sourceWidth || $variant->height > $sourceHeight;
    }

    /**
     * The width in the descriptor: the box width, except for `contain`, where
     * the box may be narrower than the image that fits in it.
     */
    private static function outputWidth(Variant $variant, int $sourceWidth, int $sourceHeight): int
    {
        if (VariantFit::Contain !== $variant->fit) {
            return $variant->width;
        }

        return max(1, (int) round($sourceWidth * self::containScale($variant, $sourceWidth, $sourceHeight)));
    }
}
