<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Widget;
use Netzmacht\Contao\Toolkit\Callback\Invoker;
use Netzmacht\Contao\Toolkit\Dca\DcaManager;
use Netzmacht\Contao\Toolkit\Dca\Definition;
use Netzmacht\Contao\Toolkit\Dca\Formatter\Formatter;
use Netzmacht\Contao\Toolkit\Routing\RequestScopeMatcher;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\CheckboxWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\SelectWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\TextWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\DcaFormType;
use Netzmacht\ContaoFormBundle\Form\Extension\WidgetClassExtension;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

use function array_keys;

final class DcaFormTypeTest extends TestCase
{
    public function testMandatoryFieldRejectsEmptyValue(): void
    {
        $form = $this->createForm(['name' => ['inputType' => 'text', 'eval' => ['mandatory' => true]]]);

        $form->submit(['name' => '']);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('name')->getErrors());
    }

    public function testMandatoryCheckboxRejectsUncheckedValue(): void
    {
        $form = $this->createForm(['agree' => ['inputType' => 'checkbox', 'eval' => ['mandatory' => true]]]);

        $form->submit([]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('agree')->getErrors());
    }

    public function testOptionalFieldAcceptsEmptyValue(): void
    {
        $form = $this->createForm(['name' => ['inputType' => 'text']]);

        $form->submit(['name' => '']);

        self::assertTrue($form->isValid());
    }

    public function testAllFieldsAreUsedWithoutFieldsOption(): void
    {
        $form = $this->createForm(
            ['first' => ['inputType' => 'text'], 'second' => ['inputType' => 'text']],
            [],
        );

        self::assertSame(['first', 'second'], array_keys($form->all()));
    }

    public function testCallbackFiltersFields(): void
    {
        $form = $this->createForm(
            ['first' => ['inputType' => 'text'], 'second' => ['inputType' => 'text']],
            ['callback' => static fn (array $config, string $name): array|null => $name === 'second' ? $config : null],
        );

        self::assertSame(['second'], array_keys($form->all()));
    }

    public function testUnknownFieldThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Field "missing" is not defined in data container "tl_test"');

        $this->createForm(['name' => ['inputType' => 'text']], ['fields' => ['missing']]);
    }

    public function testEmptyValueOfFieldWithoutSqlDefinition(): void
    {
        $form = $this->createForm(['name' => ['inputType' => 'text', 'eval' => ['nullIfEmpty' => true]]]);

        $form->submit(['name' => '']);

        self::assertTrue($form->isValid());
        self::assertSame('', $form->get('name')->getData());
    }

    public function testMinlengthOfZeroAddsNoAttribute(): void
    {
        $form = $this->createForm(['name' => ['inputType' => 'text', 'eval' => ['minlength' => 0]]]);

        self::assertArrayNotHasKey('minlength', $form->get('name')->getConfig()->getOption('attr'));
    }

    /**
     * @param array<string,array<string,mixed>> $fields
     * @param array<string,mixed>|null          $options Form options. If null, all fields are passed.
     * @param (callable(mixed):mixed)|null      $format  Formats the value of an option.
     */
    private function createForm(array $fields, array|null $options = null, callable|null $format = null): FormInterface
    {
        $dca        = ['fields' => $fields];
        $definition = new Definition('tl_test', $dca);
        $formatter  = $this->createStub(Formatter::class);
        $format   ??= static fn (mixed $value): mixed => $value;
        $formatter->method('formatValue')->willReturnCallback(
            static fn (mixed ...$arguments): mixed => $format($arguments[1]),
        );

        $dcaManager = $this->createStub(DcaManager::class);
        $dcaManager->method('getDefinition')->willReturn($definition);
        $dcaManager->method('getFormatter')->willReturn($formatter);

        $framework     = $this->createStub(ContaoFramework::class);
        $widgetAdapter = $this->createStub(Adapter::class);
        $widgetAdapter->method('__call')->willReturnCallback(
            static fn (string $method, array $arguments): mixed => Widget::$method(...$arguments),
        );
        $framework->method('getAdapter')->willReturn($widgetAdapter);

        $invoker = new Invoker($this->createStub(Adapter::class));
        $builder = new WidgetTypeBuilder(
            [
                new CheckboxWidgetMapper($framework),
                new SelectWidgetMapper($framework, $invoker),
                new TextWidgetMapper($framework),
            ],
        );

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addType(new DcaFormType($dcaManager, $builder))
            ->addTypeExtension(
                new WidgetClassExtension($this->createStub(RequestScopeMatcher::class), new BackendFeatures(null)),
            )
            ->getFormFactory()
            ->create(
                DcaFormType::class,
                null,
                ['dataContainer' => 'tl_test'] + ($options ?? ['fields' => array_keys($fields)]),
            );
    }
}
