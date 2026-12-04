<?php

declare(strict_types=1);

namespace Contenir\Asset\Mezzio\Service;

use Contenir\Storage\Exception\StorageException;
use Contenir\Storage\ImageMeta;
use Contenir\Storage\StorageInterface;

use function array_key_exists;

/**
 * The pixel size of a stored source image, so a srcset can leave out
 * candidates the source cannot fill.
 *
 * Reading the size can cost a read of the whole object (the S3 backend does),
 * so each answer is kept for the rest of the request. An image whose size
 * cannot be read is remembered as unknown, and the caller keeps its whole
 * ladder.
 *
 * @api
 */
final class SourceSizeProvider
{
    /** @var array<string, ImageMeta|null> Path => its size, or null when unreadable. */
    private array $answers = [];

    public function __construct(
        private readonly StorageInterface $storage,
    ) {}

    public function size(string $path): ?ImageMeta
    {
        if (array_key_exists($path, $this->answers)) {
            return $this->answers[$path];
        }

        try {
            $meta = $this->storage->imageMeta($path);
        } catch (StorageException) {
            $meta = null;
        }

        return $this->answers[$path] = $meta;
    }
}
