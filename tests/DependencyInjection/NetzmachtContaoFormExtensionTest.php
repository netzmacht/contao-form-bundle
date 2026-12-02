<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\DependencyInjection;

use Netzmacht\ContaoFormBundle\DependencyInjection\NetzmachtContaoFormExtension;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\PrioritizedFormFieldMapper;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\PrioritizedWidgetMapper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\ResolveInstanceofConditionalsPass;
use Symfony\Component\DependencyInjection\Compiler\ResolveTaggedIteratorArgumentPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

use function array_map;
use function array_values;
use function strval;

final class NetzmachtContaoFormExtensionTest extends TestCase
{
    public function testFormFieldMapperOfTheApplicationIsUsedBeforeTheBuiltInMappers(): void
    {
        $mappers = $this->mappers(
            PrioritizedFormFieldMapper::class,
            'netzmacht.contao_form.form_generator.type_builder',
        );

        self::assertSame(PrioritizedFormFieldMapper::class, $mappers[0]);
        self::assertContains('netzmacht.contao_form.form_generator.mapper.text', $mappers);
        self::assertContains('netzmacht.contao_form.form_generator.mapper.range', $mappers);
        // Altcha is available in the installed Contao version
        self::assertContains('netzmacht.contao_form.form_generator.mapper.altcha', $mappers);
    }

    public function testWidgetMapperOfTheApplicationIsUsedBeforeTheBuiltInMappers(): void
    {
        $mappers = $this->mappers(PrioritizedWidgetMapper::class, 'netzmacht.contao_form.dca_form.type_builder');

        self::assertSame(PrioritizedWidgetMapper::class, $mappers[0]);
        self::assertContains('netzmacht.contao_form.dca_form.mapper.text', $mappers);
        self::assertContains('netzmacht.contao_form.dca_form.mapper.input_unit', $mappers);
        self::assertContains('netzmacht.contao_form.dca_form.mapper.trbl', $mappers);
        self::assertContains('netzmacht.contao_form.dca_form.mapper.list_wizard', $mappers);
        self::assertContains('netzmacht.contao_form.dca_form.mapper.key_value_wizard', $mappers);
    }

    /**
     * Register the mapper as autoconfigured service of an application and get the ordered mapper service ids of the
     * type builder.
     *
     * @param class-string $mapperClass
     *
     * @return list<string>
     */
    private function mappers(string $mapperClass, string $typeBuilder): array
    {
        $container = new ContainerBuilder();
        (new NetzmachtContaoFormExtension())->load([], $container);

        $container->setDefinition($mapperClass, (new Definition($mapperClass))->setAutoconfigured(true));

        (new ResolveInstanceofConditionalsPass())->process($container);
        (new ResolveTaggedIteratorArgumentPass())->process($container);

        $argument = $container->getDefinition($typeBuilder)->getArgument(0);
        self::assertInstanceOf(TaggedIteratorArgument::class, $argument);

        return array_values(array_map(strval(...), $argument->getValues()));
    }
}
