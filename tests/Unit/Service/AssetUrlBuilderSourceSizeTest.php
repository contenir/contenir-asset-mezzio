<?php

declare(strict_types=1);

namespace Contenir\Asset\Mezzio\Tests\Unit\Service;

use Contenir\Asset\Mezzio\Service\AssetUrlBuilder;
use Contenir\Storage\ImageMeta;
use Contenir\Storage\Variant;
use Contenir\Storage\VariantFit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A srcset offers no rung larger than its source, by fit.
 */
#[Group('unit')]
final class AssetUrlBuilderSourceSizeTest extends TestCase
{
    /**
     * @return iterable<string, array{list<Variant>, int, int, string}>
     */
    public static function containLadderProvider(): iterable
    {
        yield 'contain box that only shrinks a portrait stays, at its true width' => [
            [new Variant('r960', 960, 540, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/r960/p.jpg 360w',
        ];
        yield 'contain box larger on every side is too large' => [
            [new Variant('r960', 960, 1300, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/r960/p.jpg 800w',
        ];
        yield 'contain box larger on one side only stays' => [
            [new Variant('r800', 800, 1300, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/r800/p.jpg 800w',
        ];
        yield 'contain box wider only is too large' => [
            [new Variant('r640', 640, 0, VariantFit::Contain), new Variant('r960', 960, 0, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/r640/p.jpg 640w, /a/_variant/r960/p.jpg 800w',
        ];
        yield 'contain box taller only is too large' => [
            [new Variant('h1300', 0, 1300, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/h1300/p.jpg 800w',
        ];
        yield 'contain box taller only that shrinks stays at its true width' => [
            [new Variant('h600', 0, 600, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/h600/p.jpg 400w',
        ];
        yield 'a rung too large does not hide the smaller ones after it' => [
            [new Variant('r960', 960, 720), new Variant('r320', 320, 240)],
            755,
            600,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r960/p.jpg 755w',
        ];
        yield 'cover rung as wide as the source stays in its place' => [
            [new Variant('r640', 640, 300), new Variant('r320', 320, 240)],
            640,
            480,
            '/a/_variant/r640/p.jpg 640w, /a/_variant/r320/p.jpg 320w',
        ];
        yield 'contain rung that exactly fits the source stays in its place' => [
            [new Variant('c800', 800, 1300, VariantFit::Contain), new Variant('r320', 320, 240)],
            800,
            1200,
            '/a/_variant/c800/p.jpg 800w, /a/_variant/r320/p.jpg 320w',
        ];
        yield 'cover rung as tall as the source stays' => [
            [new Variant('r400', 400, 480), new Variant('r960', 960, 720)],
            640,
            480,
            '/a/_variant/r400/p.jpg 400w, /a/_variant/r960/p.jpg 640w',
        ];
        yield 'contain width rounds up from a half' => [
            [new Variant('h700', 0, 700, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/h700/p.jpg 467w',
        ];
        yield 'contain width rounds down below a half' => [
            [new Variant('h500', 0, 500, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/h500/p.jpg 333w',
        ];
        yield 'contain box that sets no side stays at the source width' => [
            [new Variant('any', 0, 0, VariantFit::Contain)],
            800,
            1200,
            '/a/_variant/any/p.jpg 800w',
        ];
        yield 'tiny contain box never describes a zero width' => [
            [new Variant('dot', 1, 1, VariantFit::Contain)],
            1000,
            4000,
            '/a/_variant/dot/p.jpg 1w',
        ];
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function emptySizeProvider(): iterable
    {
        yield 'no width' => [0, 100];
        yield 'no height' => [100, 0];
    }

    /**
     * @return iterable<string, array{list<Variant>, int, int, string}>
     */
    public static function ladderProvider(): iterable
    {
        $cover = [
            new Variant('r320', 320, 240),
            new Variant('r640', 640, 480),
            new Variant('r960', 960, 720),
        ];

        yield 'every rung fits' => [
            $cover,
            2000,
            1500,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 640w, /a/_variant/r960/p.jpg 960w',
        ];
        yield 'source between two rungs keeps the first larger one at the source width' => [
            $cover,
            755,
            600,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 640w, /a/_variant/r960/p.jpg 755w',
        ];
        yield 'source equal to a rung keeps it and adds no duplicate' => [
            $cover,
            640,
            480,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 640w',
        ];
        yield 'every rung too large leaves the first at the source width' => [
            $cover,
            200,
            150,
            '/a/_variant/r320/p.jpg 200w',
        ];
        yield 'cover rung taller than the source is too large' => [
            [new Variant('r320', 320, 240), new Variant('r640', 640, 480)],
            1000,
            400,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 1000w',
        ];
        yield 'fill rung taller than the source is too large' => [
            [new Variant('r320', 320, 240, VariantFit::Fill), new Variant('r640', 640, 480, VariantFit::Fill)],
            1000,
            400,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 1000w',
        ];
        yield 'fill rung wider than the source is too large' => [
            [new Variant('r320', 320, 240, VariantFit::Fill), new Variant('r640', 640, 480, VariantFit::Fill)],
            500,
            900,
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 500w',
        ];
    }

    #[Test]
    public function srcsetEncodesThePathOfTheOnlyCandidateAndHonoursTheFormat(): void
    {
        $variants = [new Variant('r640', 640, 480)];

        static::assertSame(
            '/a/_variant/r640/my%20photo.webp 300w',
            (new AssetUrlBuilder(''))->srcset('/a/my photo.jpg', $variants, 'webp', new ImageMeta(300, 200, 'x')),
        );
    }

    #[Test]
    public function srcsetKeepsAnEmptyLadderEmpty(): void
    {
        static::assertSame('', (new AssetUrlBuilder(''))->srcset('/a/p.jpg', [], source: new ImageMeta(10, 10, 'x')));
    }

    #[Test]
    #[DataProvider('emptySizeProvider')]
    public function srcsetKeepsEveryRungWhenTheSizeIsEmpty(int $width, int $height): void
    {
        $variants = [new Variant('r320', 320, 240), new Variant('r640', 640, 480)];

        static::assertSame(
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 640w',
            (new AssetUrlBuilder(''))->srcset('/a/p.jpg', $variants, source: new ImageMeta($width, $height, 'x')),
        );
    }

    #[Test]
    public function srcsetKeepsEveryRungWhenTheSizeIsUnknown(): void
    {
        $variants = [new Variant('r320', 320, 240), new Variant('r640', 640, 480, VariantFit::Contain)];

        static::assertSame(
            '/a/_variant/r320/p.jpg 320w, /a/_variant/r640/p.jpg 640w',
            (new AssetUrlBuilder(''))->srcset('/a/p.jpg', $variants),
        );
    }

    /**
     * @param list<Variant> $variants
     */
    #[Test]
    #[DataProvider('ladderProvider')]
    #[DataProvider('containLadderProvider')]
    public function srcsetLeavesOutRungsTooLargeForTheSource(
        array $variants,
        int $width,
        int $height,
        string $expected,
    ): void {
        $builder = new AssetUrlBuilder('');

        static::assertSame($expected, $builder->srcset('/a/p.jpg', $variants, source: new ImageMeta(
            $width,
            $height,
            'image/jpeg',
        )));
    }
}
