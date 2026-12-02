<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Assert\AssertionFailedException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\Contao\Toolkit\Callback\Invoker as CallbackInvoker;
use Netzmacht\ContaoFormBundle\Form\DcaForm\ChoiceOptions;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;

/**
 * Base class of the widgets with text fields and a unit select menu (inputUnit, trbl).
 *
 * Like Contao, the attributes and the constraints of the widget (mandatory, minlength, maxlength, rgxp) apply to every
 * text field. The options of the widget are the units.
 *
 * @psalm-suppress PropertyNotSetInConstructor
 */
abstract class AbstractUnitWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The option of the form type taking the options of the text fields.
     *
     * @psalm-suppress PropertyNotSetInConstructor
     */
    protected string $textOptions;

    /**
     * @param ContaoFramework $framework       Contao framework.
     * @param CallbackInvoker $callbackInvoker Callback invoker.
     *
     * @throws AssertionFailedException When type class or field type is not given.
     */
    public function __construct(ContaoFramework $framework, private readonly CallbackInvoker $callbackInvoker)
    {
        parent::__construct($framework);

        $this->options['emptyData'] = false;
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
        $units   = (new ChoiceOptions($this->callbackInvoker))->apply($name, [], $config, $context);

        $options[$this->textOptions] = [
            'attr'        => $options['attr'],
            'constraints' => $options['constraints'] ?? [],
        ];
        $options['units']            = $units['choices'];
        $options['unit_options']     = isset($units['choice_label']) ? ['choice_label' => $units['choice_label']] : [];

        unset($options['attr'], $options['constraints']);

        return $options;
    }
}
