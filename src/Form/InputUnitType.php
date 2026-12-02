<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Netzmacht\ContaoFormBundle\Form\DataTransformer\DeserializingTransformer;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_replace;

/**
 * A value with a unit like the inputUnit widget of Contao. The data is an array with the keys value and unit.
 *
 * A serialized value, e.g. of a record, is deserialized. Errors of the value and the unit are shown at this field.
 */
final class InputUnitType extends AbstractType
{
    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'units'          => [],
                'unit_options'   => [],
                'value_options'  => [],
                'error_bubbling' => false,
            ],
        );

        $resolver->setAllowedTypes('units', 'array');
        $resolver->setAllowedTypes('unit_options', 'array');
        $resolver->setAllowedTypes('value_options', 'array');
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'value',
            TextType::class,
            array_replace(
                ['label' => false, 'error_bubbling' => true, 'block_prefix' => 'contao_text_unit'],
                $options['value_options'],
            ),
        );
        $builder->add('unit', ChoiceType::class, UnitOptions::create($options['units'], $options['unit_options']));
        $builder->addModelTransformer(new DeserializingTransformer());
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_input_unit';
    }
}
