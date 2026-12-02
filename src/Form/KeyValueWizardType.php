<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Netzmacht\ContaoFormBundle\Form\EventListener\ContaoListListener;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function is_array;
use function is_scalar;
use function trim;

/**
 * Key value pairs like the keyValueWizard widget of Contao. The data is a list of arrays with the keys key and value.
 *
 * Like Contao, rows without key are removed unless allow_empty_keys is enabled, then only empty rows are removed. A
 * serialized value, e.g. of a record, is deserialized. Errors of the rows are shown at this field. The backend form
 * theme uses the contao--row-wizard controller of Contao 5.6+ to add, copy, delete and sort the rows.
 */
final class KeyValueWizardType extends AbstractType
{
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'entry_type'       => KeyValueType::class,
                'allow_add'        => true,
                'allow_delete'     => true,
                'prototype'        => true,
                'error_bubbling'   => false,
                'key_label'        => null,
                'value_label'      => null,
                'allow_empty_keys' => false,
                'delete_empty'     => static function (Options $options): callable {
                    $allowEmptyKeys = (bool) $options['allow_empty_keys'];

                    return static fn (mixed $row): bool => self::isEmptyRow($row, $allowEmptyKeys);
                },
            ],
        );

        $resolver->setAllowedTypes('key_label', ['string', 'null']);
        $resolver->setAllowedTypes('value_label', ['string', 'null']);
        $resolver->setAllowedTypes('allow_empty_keys', 'bool');
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        ContaoListListener::register($builder);
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['key_label']   = $options['key_label'];
        $view->vars['value_label'] = $options['value_label'];
    }

    #[Override]
    public function getParent(): string
    {
        return CollectionType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_key_value_wizard';
    }

    /**
     * Check if a row is empty like Contao does it.
     *
     * @param mixed $row            The submitted row.
     * @param bool  $allowEmptyKeys Whether a row without key but with value is kept.
     */
    private static function isEmptyRow(mixed $row, bool $allowEmptyKeys): bool
    {
        if (! is_array($row)) {
            return true;
        }

        $key = is_scalar($row['key'] ?? null) ? trim((string) $row['key']) : '';
        if ($key !== '') {
            return false;
        }

        if (! $allowEmptyKeys) {
            return true;
        }

        return (is_scalar($row['value'] ?? null) ? trim((string) $row['value']) : '') === '';
    }
}
