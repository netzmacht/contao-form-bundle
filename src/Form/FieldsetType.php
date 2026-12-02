<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function is_array;
use function is_callable;
use function trigger_deprecation;

/**
 * Originally a part of https://github.com/adamquaile/AdamQuaileFieldsetBundle by Adam Quaile
 */
final class FieldsetType extends AbstractType
{
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'legend' => '',
                'inherit_data' => true,
                'options' => [],
                'fields' => [],
                'label' => false,
            ])
            ->addAllowedTypes('fields', ['array', 'callable']);
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (empty($options['fields'])) {
            return;
        }

        if (is_callable($options['fields'])) {
            $options['fields']($builder);
        } elseif (is_array($options['fields'])) {
            foreach ($options['fields'] as $field) {
                $builder->add($field['name'], $field['type'], $this->getFieldOptions($field));
            }
        }
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['legend'] === false) {
            return;
        }

        $view->vars['legend'] = $options['legend'];
    }

    public function getName(): string
    {
        return 'fieldset';
    }

    /**
     * Get the options of a field. The key "attr" is supported for backward compatibility.
     *
     * @param array<string,mixed> $field The field configuration.
     *
     * @return array<string,mixed>
     */
    private function getFieldOptions(array $field): array
    {
        if (isset($field['options'])) {
            return $field['options'];
        }

        if (! isset($field['attr'])) {
            return [];
        }

        trigger_deprecation(
            'netzmacht/contao-form-bundle',
            '2.1',
            'Passing the options of the field "%s" of a fieldset as "attr" is deprecated, use "options" instead.',
            $field['name'],
        );

        return $field['attr'];
    }
}
