<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\DcaForm\Mapper;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\Contao\Toolkit\Callback\Invoker;
use Netzmacht\Contao\Toolkit\Dca\Definition;
use Netzmacht\Contao\Toolkit\Dca\Formatter\Formatter;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\MultipleCheckboxesWizard;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\RadioWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\SelectWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\TextareaWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\TextWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use PHPUnit\Framework\TestCase;

/** The DCA mappers pass on only the backend features their widget supports. */
final class BackendFeatureMappingTest extends TestCase
{
    public function testSelectPassesChosen(): void
    {
        $mapper = new SelectWidgetMapper($this->framework(), $this->invoker());

        self::assertSame(
            ['class' => null, 'be_class' => null, 'fe_class' => null, 'chosen' => true],
            $this->widgetOptions($mapper, ['inputType' => 'select', 'eval' => ['chosen' => true]]),
        );
        self::assertFalse($this->widgetOptions($mapper, ['inputType' => 'select'])['chosen']);
    }

    public function testTextPassesColorPicker(): void
    {
        $mapper = new TextWidgetMapper($this->framework());

        self::assertTrue(
            $this->widgetOptions($mapper, ['inputType' => 'text', 'eval' => ['colorpicker' => true]])['color_picker'],
        );
        self::assertArrayNotHasKey('chosen', $this->widgetOptions($mapper, ['inputType' => 'text']));
    }

    public function testTextPassesDcaPicker(): void
    {
        $mapper = new TextWidgetMapper($this->framework());
        $picker = ['context' => 'file', 'filesOnly' => true];

        self::assertTrue(
            $this->widgetOptions($mapper, ['inputType' => 'text', 'eval' => ['dcaPicker' => true]])['picker'],
        );
        self::assertSame(
            ['context' => 'file', 'extras' => ['filesOnly' => true]],
            $this->widgetOptions($mapper, ['inputType' => 'text', 'eval' => ['dcaPicker' => $picker]])['picker'],
        );
        self::assertSame(
            ['context' => 'link', 'extras' => ['providers' => ['pagePicker']]],
            $this->widgetOptions(
                $mapper,
                ['inputType' => 'text', 'eval' => ['dcaPicker' => ['providers' => ['pagePicker']]]],
            )['picker'],
        );
        self::assertFalse($this->widgetOptions($mapper, ['inputType' => 'text'])['picker']);
    }

    public function testTextareaGrowsUnlessDisabled(): void
    {
        $mapper = new TextareaWidgetMapper($this->framework());

        self::assertTrue($this->widgetOptions($mapper, ['inputType' => 'textarea'])['autogrow']);
        self::assertFalse(
            $this->widgetOptions($mapper, ['inputType' => 'textarea', 'eval' => ['autogrow' => false]])['autogrow'],
        );
    }

    public function testCheckboxListOffersSelectAll(): void
    {
        $mapper = new MultipleCheckboxesWizard($this->framework(), $this->invoker());

        self::assertTrue(
            $this->widgetOptions(
                $mapper,
                ['inputType' => 'checkbox', 'options' => ['a', 'b'], 'eval' => ['multiple' => true]],
            )['check_all'],
        );
    }

    public function testOtherWidgetsPassNoBackendFeatures(): void
    {
        $mapper = new RadioWidgetMapper($this->framework(), $this->invoker());

        self::assertSame(
            ['class' => null, 'be_class' => null, 'fe_class' => null],
            $this->widgetOptions($mapper, ['inputType' => 'radio', 'eval' => ['chosen' => true]]),
        );
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function widgetOptions(WidgetMapper $mapper, array $config): array
    {
        $dca       = ['fields' => ['field' => $config]];
        $formatter = $this->createStub(Formatter::class);
        $formatter->method('formatValue')->willReturnArgument(1);

        $options = $mapper->getOptions(
            'field',
            $config,
            new Context(new Definition('tl_test', $dca), $formatter, null),
            new WidgetTypeBuilder([]),
            static fn (): array => [],
        );

        /** @var array<string, mixed> $widget */
        $widget = $options['contaoWidget'];

        return $widget;
    }

    private function framework(): ContaoFramework
    {
        return $this->createStub(ContaoFramework::class);
    }

    private function invoker(): Invoker
    {
        return new Invoker($this->createStub(Adapter::class));
    }
}
