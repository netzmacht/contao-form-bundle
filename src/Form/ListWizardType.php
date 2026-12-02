<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Netzmacht\ContaoFormBundle\Form\EventListener\ContaoListListener;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_replace;

/**
 * A list of texts like the listWizard widget of Contao. The data is a list of strings, empty entries are removed.
 *
 * A serialized value, e.g. of a record, is deserialized. Errors of the entries are shown at this field. The backend
 * form theme uses the contao--row-wizard controller of Contao 5.6+ to add, copy, delete and sort the entries.
 */
final class ListWizardType extends AbstractType
{
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'entry_type'     => TextType::class,
                'allow_add'      => true,
                'allow_delete'   => true,
                'delete_empty'   => true,
                'prototype'      => true,
                'error_bubbling' => false,
            ],
        );

        $resolver->addNormalizer(
            'entry_options',
            /** @return array<string,mixed> */
            static fn (mixed ...$arguments): array => array_replace(
                ['label' => false, 'error_bubbling' => true],
                (array) $arguments[1],
            ),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        ContaoListListener::register($builder);
    }

    #[Override]
    public function getParent(): string
    {
        return CollectionType::class;
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_list_wizard';
    }
}
