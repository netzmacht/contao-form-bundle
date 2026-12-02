<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Filter;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Netzmacht\ContaoFormBundle\Filter\ContaoInputFilter;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use PHPUnit\Framework\TestCase;

final class ContaoInputFilterTest extends TestCase
{
    /** @var list<array{string, list<mixed>}> */
    private array $calls = [];

    public function testContao6ReturnsTheRawDataIfHtmlIsNotAllowed(): void
    {
        $filter = $this->createFilter('6.0.0.0', false);

        self::assertSame('<b>A & B</b>', $filter->filter('<b>A & B</b>'));
        self::assertSame('<b>A & B</b>', $filter->filter('<b>A & B</b>', true));
        self::assertSame([], $this->calls);
    }

    public function testContao6ReturnsTheRawDataForPreservedTags(): void
    {
        $filter = $this->createFilter('6.0.0.0', false);

        self::assertSame('<script>x</script>', $filter->filterRaw('<script>x</script>'));
        self::assertSame([], $this->calls);
    }

    public function testContao6SanitizesHtmlAndEncodesInsertTagsInTheFrontend(): void
    {
        $filter = $this->createFilter('6.0.0.0', false);

        self::assertSame('<b>x</b>|stripTags|encodeInsertTags', $filter->filter('<b>x</b>', false, true));
        self::assertSame(
            [
                ['stripTags', ['<b>x</b>', '<b>', 'class']],
                ['encodeInsertTags', ['<b>x</b>|stripTags']],
            ],
            $this->calls,
        );
    }

    public function testContao6SanitizesHtmlWithoutEncodingInsertTagsInTheBackend(): void
    {
        $filter = $this->createFilter('6.0.0.0', true);

        self::assertSame('<b>x</b>|stripTags', $filter->filter('<b>x</b>', false, true));
    }

    public function testContao5EncodesTheInput(): void
    {
        $filter = $this->createFilter('5.7.17.0', true);

        self::assertSame(
            'x|decodeEntities|xssClean|stripTags|encodeSpecialChars',
            $filter->filter('x'),
        );
        self::assertSame(['stripTags', ['x|decodeEntities|xssClean', '']], $this->calls[2]);
    }

    public function testContao5KeepsTheEntitiesDecodedIfRequested(): void
    {
        $filter = $this->createFilter('5.7.17.0', true);

        self::assertSame('x|decodeEntities|xssClean|stripTags', $filter->filter('x', true, true));
        self::assertSame(['stripTags', ['x|decodeEntities|xssClean', '<b>']], $this->calls[2]);
    }

    public function testContao5FiltersPreservedTags(): void
    {
        $filter = $this->createFilter('5.7.17.0', false);

        self::assertSame('x|preserveBasicEntities|xssClean|encodeInsertTags', $filter->filterRaw('x'));
    }

    private function createFilter(string $contaoVersion, bool $backend): ContaoInputFilter
    {
        $this->calls = [];

        $inputAdapter = $this->createStub(Adapter::class);
        $inputAdapter->method('__call')->willReturnCallback(
            function (string $method, array $arguments): string {
                /** @psalm-var list<mixed> $arguments */
                $this->calls[] = [$method, $arguments];

                return $arguments[0] . '|' . $method;
            },
        );

        $configAdapter = $this->createStub(Adapter::class);
        $configAdapter->method('__call')->willReturnCallback(
            static fn (string $method, array $arguments): string => match ($arguments[0]) {
                'allowedTags' => '<b>',
                'allowedAttributes' => 'class',
                default => '',
            },
        );

        $scopeMatcher = $this->createStub(ScopeMatcher::class);
        $scopeMatcher->method('isBackendRequest')->willReturn($backend);

        return new ContaoInputFilter(
            $inputAdapter,
            $configAdapter,
            $scopeMatcher,
            new BackendFeatures($contaoVersion),
        );
    }
}
