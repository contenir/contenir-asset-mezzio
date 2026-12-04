<?php

declare(strict_types=1);

namespace Contenir\Asset\Mezzio\Tests\Unit\Service;

use Contenir\Asset\Mezzio\Service\SourceSizeProvider;
use Contenir\Storage\Exception\InvalidPathException;
use Contenir\Storage\Exception\NotFoundException;
use Contenir\Storage\ImageMeta;
use Contenir\Storage\StorageInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class SourceSizeProviderTest extends TestCase
{
    #[Test]
    public function aMissingImageHasNoSizeAndIsNotReadAgain(): void
    {
        $storage = $this->createMock(StorageInterface::class);
        $storage->expects(static::once())->method('imageMeta')->willThrowException(NotFoundException::forPath('a'));
        $provider = new SourceSizeProvider($storage);

        static::assertNull($provider->size('a'));
        static::assertNull($provider->size('a'));
    }

    #[Test]
    public function anUnsafePathHasNoSize(): void
    {
        $storage = $this->createStub(StorageInterface::class);
        $storage->method('imageMeta')->willThrowException(InvalidPathException::forTraversal('../x'));

        static::assertNull((new SourceSizeProvider($storage))->size('../x'));
    }

    #[Test]
    public function readsEachPathSeparately(): void
    {
        $storage = $this->createMock(StorageInterface::class);
        $storage->expects(static::exactly(2))
            ->method('imageMeta')
            ->willReturnCallback(
                static fn(string $path): ImageMeta => new ImageMeta('a' === $path ? 1 : 2, 1, 'image/png'),
            );
        $provider = new SourceSizeProvider($storage);

        static::assertSame(1, $provider->size('a')?->width);
        static::assertSame(2, $provider->size('b')?->width);
    }

    #[Test]
    public function readsTheSizeFromStorageOncePerPath(): void
    {
        $meta    = new ImageMeta(800, 600, 'image/jpeg');
        $storage = $this->createMock(StorageInterface::class);
        $storage->expects(static::once())->method('imageMeta')->with('a/p.jpg')->willReturn($meta);
        $provider = new SourceSizeProvider($storage);

        static::assertSame($meta, $provider->size('a/p.jpg'));
        static::assertSame($meta, $provider->size('a/p.jpg'));
    }
}
