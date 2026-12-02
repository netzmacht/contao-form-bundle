<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\ListWizardType;
use Override;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Maps the listWizard widget to the ListWizardType.
 *
 * A mandatory list requires an entry, the attributes and the other constraints (minlength, maxlength, rgxp) apply to
 * every entry.
 *
 * @psalm-suppress PropertyNotSetInConstructor
 */
final class ListWizardWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The widget type.
     */
    protected string $widgetType = 'listWizard';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = ListWizardType::class;

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(
        string $name,
        array $config,
        Context $context,
        WidgetTypeBuilder $fieldTypeBuilder,
        callable $next,
    ): array {
        $this->options['emptyData'] = false;

        $options     = parent::getOptions($name, $config, $context, $fieldTypeBuilder, $next);
        $constraints = [];
        $entry       = ['attr' => $options['attr'], 'constraints' => []];

        foreach ($options['constraints'] ?? [] as $constraint) {
            if ($constraint instanceof NotBlank) {
                $constraints[] = $constraint;
            } else {
                $entry['constraints'][] = $constraint;
            }
        }

        $options['constraints']   = $constraints;
        $options['entry_options'] = $entry;
        unset($options['attr']);

        return $options;
    }
}
