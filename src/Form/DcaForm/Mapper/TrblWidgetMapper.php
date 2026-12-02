<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\TrblType;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Maps the trbl widget to the TrblType.
 */
final class TrblWidgetMapper extends AbstractUnitWidgetMapper
{
    /**
     * The widget type.
     */
    protected string $widgetType = 'trbl';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = TrblType::class;

    /**
     * The option of the form type taking the options of the text fields.
     */
    protected string $textOptions = 'side_options';
}
