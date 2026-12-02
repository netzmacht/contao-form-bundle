<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/** A row of the KeyValueWizardType with the keys key and value. */
final class KeyValueType extends AbstractType
{
    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('key', TextType::class, ['label' => false, 'error_bubbling' => true, 'empty_data' => '']);
        $builder->add('value', TextType::class, ['label' => false, 'error_bubbling' => true, 'empty_data' => '']);
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_key_value';
    }
}
