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
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\InputUnitWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\KeyValueWizardWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\ListWizardWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\SelectWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\TextWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper\TrblWidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\DcaFormType;
use Netzmacht\ContaoFormBundle\Form\Extension\WidgetClassExtension;
use Netzmacht\ContaoFormBundle\Form\InputUnitType;
use Netzmacht\ContaoFormBundle\Form\KeyValueWizardType;
use Netzmacht\ContaoFormBundle\Form\ListWizardType;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

use function array_filter;
use function array_keys;
use function serialize;
use function str_repeat;

final class DcaFormTypeTest extends TestCase
{
    private const array INPUT_UNIT = ['inputType' => 'inputUnit', 'options' => ['px', 'em']];

    private const array TRBL = ['inputType' => 'trbl', 'options' => ['px', 'em']];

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

    public function testDefaultValuesAreUsedWithoutData(): void
    {
        $form = $this->createForm(
            [
                'name'   => ['inputType' => 'text', 'default' => 'foo'],
                'other'  => ['inputType' => 'text'],
                'choice' => [
                    'inputType' => 'select',
                    'options'   => ['a', 'b', 'c'],
                    'default'   => ['a', 'c'],
                    'eval'      => ['multiple' => true],
                ],
            ],
        );

        self::assertSame('foo', $form->get('name')->getData());
        self::assertNull($form->get('other')->getData());
        self::assertSame(['a', 'c'], $form->get('choice')->getData());
    }

    public function testDefaultClosureIsCalled(): void
    {
        $form = $this->createForm(
            [
                'name' => [
                    'inputType' => 'text',
                    // The form is created without data container driver
                    'default'   => static fn (mixed $driver): string => $driver === null ? 'bar' : 'unexpected',
                ],
            ],
        );

        self::assertSame('bar', $form->get('name')->getData());
    }

    public function testDefaultValuesAreNotUsedIfDataIsGiven(): void
    {
        $form = $this->createForm(['name' => ['inputType' => 'text', 'default' => 'foo']], null, null, ['name' => '']);

        self::assertSame('', $form->get('name')->getData());
    }

    public function testDefaultValuesOfUnsupportedFieldsAreIgnored(): void
    {
        $form = $this->createForm(
            [
                'name'  => ['inputType' => 'text', 'default' => 'foo'],
                'other' => ['inputType' => 'unknown', 'default' => 'x'],
            ],
            [],
        );

        self::assertArrayNotHasKey('other', (array) $form->getData());
    }

    public function testInputUnitIsMappedToInputUnitTypeWithUnits(): void
    {
        $form = $this->createForm(['size' => self::INPUT_UNIT]);

        $field = $form->get('size');
        self::assertInstanceOf(InputUnitType::class, $field->getConfig()->getType()->getInnerType());
        self::assertSame(
            ['px' => 'px', 'em' => 'em'],
            $field->get('unit')->getConfig()->getOption('choices'),
        );
    }

    public function testInputUnitDeserializesRecordValue(): void
    {
        $form = $this->createForm(
            ['size' => self::INPUT_UNIT],
            null,
            null,
            ['size' => serialize(['value' => '10', 'unit' => 'em'])],
        );

        self::assertSame('10', $form->get('size')->get('value')->getData());
        self::assertSame('em', $form->get('size')->get('unit')->getData());
    }

    public function testInputUnitSubmitsValueAndUnit(): void
    {
        $form = $this->createForm(['size' => self::INPUT_UNIT]);

        $form->submit(['size' => ['value' => '20', 'unit' => 'em']]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(['value' => '20', 'unit' => 'em'], $form->get('size')->getData());
    }

    public function testMandatoryInputUnitRejectsEmptyValue(): void
    {
        $form = $this->createForm(['size' => ['eval' => ['mandatory' => true]] + self::INPUT_UNIT]);

        $form->submit(['size' => ['value' => '', 'unit' => 'px']]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('size')->getErrors());
    }

    public function testInputUnitValidatesMaxlengthOfTheValue(): void
    {
        $form = $this->createForm(['size' => ['eval' => ['maxlength' => 3]] + self::INPUT_UNIT]);

        $form->submit(['size' => ['value' => str_repeat('1', 4), 'unit' => 'px']]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('size')->getErrors());
        self::assertSame('3', (string) $form->get('size')->get('value')->getConfig()->getOption('attr')['maxlength']);
    }

    public function testInputUnitRejectsUnknownUnit(): void
    {
        $form = $this->createForm(['size' => self::INPUT_UNIT]);

        $form->submit(['size' => ['value' => '20', 'unit' => 'pt']]);

        self::assertFalse($form->isValid());
    }

    public function testTrblSubmitsAllSidesAndUnit(): void
    {
        $form = $this->createForm(['margin' => self::TRBL]);

        $form->submit(['margin' => ['top' => '1', 'right' => '2', 'bottom' => '3', 'left' => '4', 'unit' => 'em']]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(
            ['top' => '1', 'right' => '2', 'bottom' => '3', 'left' => '4', 'unit' => 'em'],
            $form->get('margin')->getData(),
        );
    }

    public function testTrblDeserializesRecordValue(): void
    {
        $form = $this->createForm(
            ['margin' => self::TRBL],
            null,
            null,
            ['margin' => serialize(['top' => '1', 'right' => '', 'bottom' => '3', 'left' => '', 'unit' => 'em'])],
        );

        self::assertSame('3', $form->get('margin')->get('bottom')->getData());
        self::assertSame('em', $form->get('margin')->get('unit')->getData());
    }

    public function testMandatoryTrblRequiresEverySide(): void
    {
        $form = $this->createForm(['margin' => ['eval' => ['mandatory' => true]] + self::TRBL]);

        $form->submit(['margin' => ['top' => '1', 'right' => '2', 'bottom' => '', 'left' => '4', 'unit' => 'em']]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('margin')->getErrors());
    }

    public function testListWizardIsMappedToListWizardType(): void
    {
        $form = $this->createForm(['list' => ['inputType' => 'listWizard']]);

        self::assertInstanceOf(ListWizardType::class, $form->get('list')->getConfig()->getType()->getInnerType());
    }

    public function testListWizardDeserializesRecordValue(): void
    {
        $form = $this->createForm(
            ['list' => ['inputType' => 'listWizard']],
            null,
            null,
            ['list' => serialize(['a', 'b'])],
        );

        self::assertSame(['a', 'b'], $form->get('list')->getData());
        self::assertCount(2, $form->get('list'));
    }

    public function testListWizardRemovesEmptyEntries(): void
    {
        $form = $this->createForm(['list' => ['inputType' => 'listWizard']]);

        $form->submit(['list' => ['a', '', 'b']]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(['a', 'b'], $form->get('list')->getData());
    }

    public function testMandatoryListWizardRequiresAnEntry(): void
    {
        $form = $this->createForm(['list' => ['inputType' => 'listWizard', 'eval' => ['mandatory' => true]]]);

        $form->submit(['list' => ['']]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('list')->getErrors());
    }

    public function testListWizardValidatesEveryEntry(): void
    {
        $form = $this->createForm(['list' => ['inputType' => 'listWizard', 'eval' => ['maxlength' => 3]]]);

        $form->submit(['list' => ['abc', 'abcd']]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('list')->getErrors());
    }

    public function testKeyValueWizardIsMappedToKeyValueWizardType(): void
    {
        $form = $this->createForm(['pairs' => ['inputType' => 'keyValueWizard']]);

        self::assertInstanceOf(
            KeyValueWizardType::class,
            $form->get('pairs')->getConfig()->getType()->getInnerType(),
        );
    }

    public function testKeyValueWizardRemovesRowsWithoutKey(): void
    {
        $form = $this->createForm(['pairs' => ['inputType' => 'keyValueWizard']]);

        $form->submit(
            [
                'pairs' => [
                    ['key' => ' a ', 'value' => ' 1 '],
                    ['key' => '', 'value' => '2'],
                    ['key' => 'c', 'value' => ''],
                ],
            ],
        );

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(
            [['key' => 'a', 'value' => '1'], ['key' => 'c', 'value' => '']],
            $form->get('pairs')->getData(),
        );
    }

    public function testKeyValueWizardKeepsRowsWithoutKeyIfAllowed(): void
    {
        $form = $this->createForm(
            ['pairs' => ['inputType' => 'keyValueWizard', 'eval' => ['allowEmptyKeys' => true]]],
        );

        $form->submit(['pairs' => [['key' => '', 'value' => '2'], ['key' => '', 'value' => '']]]);

        self::assertSame([['key' => '', 'value' => '2']], $form->get('pairs')->getData());
    }

    public function testKeyValueWizardDeserializesRecordValue(): void
    {
        $form = $this->createForm(
            ['pairs' => ['inputType' => 'keyValueWizard']],
            null,
            null,
            ['pairs' => serialize([['key' => 'a', 'value' => '1']])],
        );

        self::assertSame('a', $form->get('pairs')->get('0')->get('key')->getData());
    }

    public function testMandatoryKeyValueWizardRequiresARowWithKey(): void
    {
        $form = $this->createForm(['pairs' => ['inputType' => 'keyValueWizard', 'eval' => ['mandatory' => true]]]);

        $form->submit(['pairs' => [['key' => '', 'value' => '1']]]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('pairs')->getErrors());
    }

    public function testOptionsCallbackKeepsGroups(): void
    {
        $form = $this->createForm(
            [
                'choice' => [
                    'inputType'        => 'select',
                    'options_callback' => static fn (): array => [
                        'Group' => ['a' => 'Alpha', 'b' => 'Beta'],
                        'c'     => 'Gamma',
                    ],
                ],
            ],
        );

        $choices = $form->createView()['choice']->vars['choices'];

        self::assertInstanceOf(ChoiceGroupView::class, $choices['Group']);
        self::assertSame(['a' => 'Alpha', 'b' => 'Beta'], $this->labels($choices['Group']->choices));
        self::assertSame(
            ['c' => 'Gamma'],
            $this->labels(array_filter($choices, static fn (object $choice): bool => $choice instanceof ChoiceView)),
        );
    }

    public function testOptionsCallbackKeepsChoicesWithSameLabel(): void
    {
        $form = $this->createForm(
            [
                'choice' => [
                    'inputType'        => 'select',
                    'options_callback' => static fn (): array => ['a' => 'Same', 'b' => 'Same'],
                ],
            ],
        );

        self::assertSame(
            ['a' => 'Same', 'b' => 'Same'],
            $this->labels($form->createView()['choice']->vars['choices']),
        );
    }

    public function testAssociativeOptionsUseKeysAsValues(): void
    {
        $form = $this->createForm(
            ['choice' => ['inputType' => 'select', 'options' => ['a' => 'Alpha', 'b' => 'Beta']]],
        );

        self::assertSame(
            ['a' => 'Alpha', 'b' => 'Beta'],
            $this->labels($form->createView()['choice']->vars['choices']),
        );
    }

    public function testOptionsListIsAssociativeIfConfigured(): void
    {
        $form = $this->createForm(
            [
                'choice' => [
                    'inputType' => 'select',
                    'options'   => [0 => 'Nein', 1 => 'Ja'],
                    'eval'      => ['isAssociative' => true],
                ],
            ],
        );

        self::assertSame(
            ['0' => 'Nein', '1' => 'Ja'],
            $this->labels($form->createView()['choice']->vars['choices']),
        );
    }

    public function testOptionsListUsesEntriesAsValuesIfNotAssociative(): void
    {
        $form = $this->createForm(
            ['choice' => ['inputType' => 'select', 'options' => [0 => 'Nein', 1 => 'Ja']]],
        );

        self::assertSame(
            ['Nein' => 'Nein', 'Ja' => 'Ja'],
            $this->labels($form->createView()['choice']->vars['choices']),
        );
    }

    public function testOptionsListUsesFormattedLabels(): void
    {
        $form = $this->createForm(
            ['choice' => ['inputType' => 'select', 'options' => ['a', 'b']]],
            null,
            static fn (mixed $value): mixed => 'Label ' . $value,
        );

        self::assertSame(
            ['a' => 'Label a', 'b' => 'Label b'],
            $this->labels($form->createView()['choice']->vars['choices']),
        );
    }

    public function testOptionsGroupsAreKept(): void
    {
        $form = $this->createForm(
            ['choice' => ['inputType' => 'select', 'options' => ['Group' => ['a', 'b'], 'c']]],
        );

        $choices = $form->createView()['choice']->vars['choices'];

        self::assertInstanceOf(ChoiceGroupView::class, $choices['Group']);
        self::assertSame(['a' => 'a', 'b' => 'b'], $this->labels($choices['Group']->choices));
    }

    /**
     * @param array<array-key,mixed> $choices
     *
     * @return array<string,string>
     */
    private function labels(array $choices): array
    {
        $labels = [];
        foreach ($choices as $choice) {
            self::assertInstanceOf(ChoiceView::class, $choice);
            self::assertIsString($choice->label);
            $labels[$choice->value] = $choice->label;
        }

        return $labels;
    }

    /**
     * @param array<string,array<string,mixed>> $fields
     * @param array<string,mixed>|null          $options Form options. If null, all fields are passed.
     * @param (callable(mixed):mixed)|null      $format  Formats the value of an option.
     * @param mixed                             $data    The data of the form.
     */
    private function createForm(
        array $fields,
        array|null $options = null,
        callable|null $format = null,
        mixed $data = null,
    ): FormInterface {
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
                new InputUnitWidgetMapper($framework, $invoker),
                new TrblWidgetMapper($framework, $invoker),
                new ListWizardWidgetMapper($framework),
                new KeyValueWizardWidgetMapper($framework),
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
                $data,
                ['dataContainer' => 'tl_test'] + ($options ?? ['fields' => array_keys($fields)]),
            );
    }
}
