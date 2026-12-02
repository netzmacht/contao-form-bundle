<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Contao\CoreBundle\Routing\PageFinder;
use Contao\System;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Provides the container parts Contao 6 needs without a booted kernel: the models read the column infos of the cache
 * directory and the date formats ask the page finder for the current page (there is none).
 *
 * @psalm-require-extends TestCase
 */
trait UsesContaoContainer
{
    private function setUpContaoContainer(): void
    {
        $pageFinder = $this->createStub(PageFinder::class);
        $pageFinder->method('getCurrentPage')->willReturn(null);

        $container = new ContainerBuilder();
        $container->setParameter('kernel.cache_dir', __DIR__);
        $container->setParameter('kernel.debug', false);
        $container->set('contao.routing.page_finder', $pageFinder);

        System::setContainer($container);
    }
}
