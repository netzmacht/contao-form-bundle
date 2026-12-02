<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\InputUnitType;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Maps the inputUnit widget to the InputUnitType.
 */
final class InputUnitWidgetMapper extends AbstractUnitWidgetMapper
{
    /**
     * The widget type.
     */
    protected string $widgetType = 'inputUnit';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = InputUnitType::class;

    /**
     * The option of the form type taking the options of the text fields.
     */
    protected string $textOptions = 'value_options';
}
