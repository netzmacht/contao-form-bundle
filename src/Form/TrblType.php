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
use function trim;

/**
 * Values for top, right, bottom and left with a unit like the trbl widget of Contao. The data is an array with the
 * keys top, right, bottom, left and unit.
 *
 * A serialized value, e.g. of a record, is deserialized. Errors of the values and the unit are shown at this field.
 */
final class TrblType extends AbstractType
{
    public const array SIDES = ['top', 'right', 'bottom', 'left'];

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'units'          => [],
                'unit_options'   => [],
                'side_options'   => [],
                'error_bubbling' => false,
            ],
        );

        $resolver->setAllowedTypes('units', 'array');
        $resolver->setAllowedTypes('unit_options', 'array');
        $resolver->setAllowedTypes('side_options', 'array');
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @psalm-var array<string,mixed> $sideOptions */
        $sideOptions = $options['side_options'];
        /** @psalm-var array<string,mixed> $attr */
        $attr = $sideOptions['attr'] ?? [];

        foreach (self::SIDES as $side) {
            $class = trim('trbl_' . $side . ' ' . (string) ($attr['class'] ?? ''));

            $builder->add(
                $side,
                TextType::class,
                array_replace(
                    ['label' => false, 'error_bubbling' => true, 'block_prefix' => 'contao_text_trbl'],
                    $sideOptions,
                    ['attr' => array_replace($attr, ['class' => $class])],
                ),
            );
        }

        $builder->add('unit', ChoiceType::class, UnitOptions::create($options['units'], $options['unit_options']));
        $builder->addModelTransformer(new DeserializingTransformer());
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_trbl';
    }
}
