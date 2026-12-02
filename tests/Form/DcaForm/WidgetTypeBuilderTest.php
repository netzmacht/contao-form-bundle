<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\DcaForm;

use Netzmacht\Contao\Toolkit\Dca\Definition;
use Netzmacht\Contao\Toolkit\Dca\Formatter\Formatter;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormTypeInterface;

final class WidgetTypeBuilderTest extends TestCase
{
    public function testOnlyTheFirstSupportingMapperBuildsTheField(): void
    {
        $builder     = new WidgetTypeBuilder([$this->mapper(TextType::class), $this->mapper(TextareaType::class)]);
        $formBuilder = Forms::createFormFactory()->createBuilder(FormType::class);
        $dca         = ['fields' => []];

        $builder->build(
            'field',
            ['inputType' => 'text'],
            new Context(new Definition('tl_test', $dca), $this->createStub(Formatter::class), null),
            static fn (): null => null,
            $formBuilder,
        );

        self::assertInstanceOf(
            TextType::class,
            $formBuilder->getForm()->get('field')->getConfig()->getType()->getInnerType(),
        );
    }

    /** @param class-string<FormTypeInterface> $typeClass */
    private function mapper(string $typeClass): WidgetMapper
    {
        $mapper = $this->createStub(WidgetMapper::class);
        $mapper->method('supports')->willReturn(true);
        $mapper->method('getTypeClass')->willReturn($typeClass);
        $mapper->method('getOptions')->willReturn([]);

        return $mapper;
    }
}
