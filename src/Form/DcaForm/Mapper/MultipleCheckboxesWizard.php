<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;

use function is_array;

/**
 * Class CheckboxWidgetMapper maps the checkbox and checkboxWizard widget to the CheckboxType
 */
final class MultipleCheckboxesWizard extends AbstractChoicesWidgetMapper
{
    /**
     * The widget type.
     */
    protected string $widgetType = 'checkbox';

    /**
     * Multiple options are allowed.
     */
    protected bool|null $multiple = true;

    /** {@inheritDoc} */
    #[Override]
    public function supports(string $name, array $config): bool
    {
        if (parent::supports($name, $config)) {
            return ! empty($config['eval']['multiple']);
        }

        if (! isset($config['inputType'])) {
            return false;
        }

        return $config['inputType'] === 'checkboxWizard';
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

        // Like the Contao backend, a list of checkboxes offers "select all" unless the options are grouped
        $options['contaoWidget']['check_all'] = ! $this->hasGroupedChoices($options['choices'] ?? []);

        return $options;
    }

    /** @param array<array-key, mixed> $choices */
    private function hasGroupedChoices(array $choices): bool
    {
        foreach ($choices as $choice) {
            if (is_array($choice)) {
                return true;
            }
        }

        return false;
    }
}
