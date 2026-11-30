<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;

/**
 * Class SelectWidgetMapper maps the select widget to the ChoicesType
 */
final class SelectWidgetMapper extends AbstractChoicesWidgetMapper
{
    /**
     * The type class.
     */
    protected string $widgetType = 'select';

    /**
     * Display the choices expanded.
     */
    protected bool $expanded = false;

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

        // Searchable select menu like eval.chosen of the Contao backend
        $options['contaoWidget']['chosen'] = (bool) ($config['eval']['chosen'] ?? false);

        return $options;
    }
}
