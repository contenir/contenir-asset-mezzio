<?php

declare(strict_types=1);

namespace Contenir\Asset\Mezzio\Service\Factory;

use Contenir\Asset\Mezzio\Container\Services;
use Contenir\Asset\Mezzio\Service\SourceSizeProvider;
use Contenir\Storage\StorageManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use UnexpectedValueException;

/**
 * Reads source sizes from the site's primary storage backend.
 */
final class SourceSizeProviderFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws UnexpectedValueException When a dependency has the wrong type.
     */
    public function __invoke(ContainerInterface $container): SourceSizeProvider
    {
        return new SourceSizeProvider(Services::get($container, StorageManager::class)->primary());
    }
}
