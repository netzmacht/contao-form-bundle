<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\KeyValueWizardType;
use Override;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Maps the keyValueWizard widget to the KeyValueWizardType.
 *
 * Like Contao, eval.keyLabel, eval.valueLabel and eval.allowEmptyKeys are supported and a mandatory field requires a
 * row with key.
 *
 * @psalm-suppress PropertyNotSetInConstructor
 */
final class KeyValueWizardWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The widget type.
     */
    protected string $widgetType = 'keyValueWizard';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = KeyValueWizardType::class;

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
        $this->options['minlength'] = false;
        $this->options['maxlength'] = false;
        $this->options['rgxp']      = false;

        $options = parent::getOptions($name, $config, $context, $fieldTypeBuilder, $next);

        $options['key_label']        = isset($config['eval']['keyLabel']) ? (string) $config['eval']['keyLabel'] : null;
        $options['value_label']      = isset($config['eval']['valueLabel'])
            ? (string) $config['eval']['valueLabel']
            : null;
        $options['allow_empty_keys'] = (bool) ($config['eval']['allowEmptyKeys'] ?? false);
        unset($options['attr']);

        return $options;
    }
}
