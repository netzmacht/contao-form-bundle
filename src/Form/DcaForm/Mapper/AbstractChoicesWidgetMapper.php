<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Assert\AssertionFailedException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\Contao\Toolkit\Callback\Invoker as CallbackInvoker;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormTypeInterface;

use function array_is_list;
use function is_array;
use function is_int;
use function is_scalar;
use function is_string;

/**
 * Class AbstractChoicesWidgetMapper is a base class for widgets being mapped to the symfony form ChoiceType
 *
 * @psalm-suppress PropertyNotSetInConstructor
 */
abstract class AbstractChoicesWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = ChoiceType::class;

    /**
     * Multiple. If null, the value is read from the model.
     */
    protected bool|null $multiple = null;

    /**
     * Display the choices expanded.
     */
    protected bool $expanded = true;

    /**
     * @param ContaoFramework $framework       Contao framework.
     * @param CallbackInvoker $callbackInvoker Callback invoker.
     *
     * @throws AssertionFailedException When type class or field type is not given.
     */
    public function __construct(ContaoFramework $framework, private readonly CallbackInvoker $callbackInvoker)
    {
        parent::__construct($framework);

        $this->options['maxlength'] = false;
        $this->options['minlength'] = false;
        $this->options['rgxp']      = false;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(
        string $name,
        array $config,
        Context $context,
        WidgetTypeBuilder $fieldTypeBuilder,
        callable $next,
    ): array {
        $options = parent::getOptions($name, $config, $context, $fieldTypeBuilder, $next);

        $options['multiple']    = $this->multiple ?? (bool) ($config['eval']['multiple'] ?? false);
        $options['expanded']    = $this->expanded;
        $options['placeholder'] = false;

        if (! empty($config['eval']['includeBlankOption'])) {
            $options['placeholder'] = ($config['eval']['blankOptionLabel'] ?? '-');
        }

        return $this->parseOptionsConfig($name, $options, $config, $context);
    }

    /**
     * Build the choices.
     *
     * The options are interpreted like Contao does it: An associative list uses its keys as values, a nested list
     * describes a group of options. As the labels of different options might be the same, the choices are indexed by
     * their value and the label is passed by the choice_label option.
     *
     * @param string              $name    Field name.
     * @param array<string,mixed> $options Form type options.
     * @param array<string,mixed> $config  Widget configuration.
     * @param Context             $context Data container context.
     *
     * @return array<string,mixed>
     */
    protected function parseOptionsConfig(string $name, array $options, array $config, Context $context): array
    {
        $options['choices'] = [];

        $values = $this->loadOptions($config, $context);
        if ($values === []) {
            return $options;
        }

        $labels        = [];
        $isAssociative = ! empty($config['eval']['isAssociative']) || ! array_is_list($values);
        $useFormatter  = empty($config['options_callback']);

        foreach ($values as $key => $value) {
            if (! is_array($value)) {
                $choice                      = $isAssociative ? $key : $value;
                $options['choices'][$choice] = $choice;
                $labels[(string) $choice]    = $this->getLabel(
                    $name,
                    $config,
                    $context,
                    $choice,
                    $value,
                    $useFormatter,
                );
                continue;
            }

            $group              = (string) $this->getReference($config, $key);
            $isAssociativeGroup = ! array_is_list($value);

            foreach ($value as $groupKey => $groupValue) {
                $choice                              = $isAssociativeGroup ? $groupKey : $groupValue;
                $options['choices'][$group][$choice] = $choice;
                $labels[(string) $choice]            = $this->getLabel(
                    $name,
                    $config,
                    $context,
                    $choice,
                    $groupValue,
                    $useFormatter,
                );
            }
        }

        $options['choice_label'] = static fn (mixed $choice, mixed $key, string $value): string => $labels[$value]
            ?? $value;

        return $options;
    }

    /**
     * Load the options from the options callback or the options of the widget configuration.
     *
     * @param array<string,mixed> $config  Widget configuration.
     * @param Context             $context Data container context.
     *
     * @return array<array-key,mixed>
     */
    private function loadOptions(array $config, Context $context): array
    {
        if (! empty($config['options_callback'])) {
            $driver  = $context->getDriver();
            $options = $this->callbackInvoker->invoke($config['options_callback'], $driver ? [$driver] : []);
        } else {
            $options = $config['options'] ?? [];
        }

        return is_array($options) ? $options : [];
    }

    /**
     * Get the label of a choice.
     *
     * The label given by the options is translated by the reference of the widget configuration like Contao does. The
     * formatter is asked for static options only as it would invoke the options callback for every option.
     *
     * @param string              $name         Field name.
     * @param array<string,mixed> $config       Widget configuration.
     * @param Context             $context      Data container context.
     * @param array-key           $choice       The value of the choice.
     * @param mixed               $label        The label given by the options.
     * @param bool                $useFormatter Whether to format the value by the formatter of the data container.
     */
    private function getLabel(
        string $name,
        array $config,
        Context $context,
        int|string $choice,
        mixed $label,
        bool $useFormatter,
    ): string {
        if ($useFormatter) {
            $formatted = $context->getFormatter()->formatValue($name, $choice, $context->getDriver());
            if (is_scalar($formatted) && $formatted !== '' && $formatted !== $choice) {
                return (string) $formatted;
            }
        }

        $label = $this->getReference($config, $label);

        return is_scalar($label) ? (string) $label : (string) $choice;
    }

    /**
     * Get the reference of a value if defined, otherwise the value itself.
     *
     * @param array<string,mixed> $config Widget configuration.
     * @param mixed               $value  The value.
     */
    private function getReference(array $config, mixed $value): mixed
    {
        if (! is_int($value) && ! is_string($value)) {
            return $value;
        }

        $reference = $config['reference'][$value] ?? null;
        if (is_array($reference)) {
            $reference = $reference[0] ?? null;
        }

        return $reference ?? $value;
    }
}
