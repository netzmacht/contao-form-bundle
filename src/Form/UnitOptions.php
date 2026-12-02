<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use function array_replace;

/** Options of the unit select menu of the InputUnitType and the TrblType. */
final class UnitOptions
{
    /**
     * @param array<array-key,mixed> $units   The units as choices.
     * @param array<string,mixed>    $options Additional options of the ChoiceType.
     *
     * @return array<string,mixed>
     */
    public static function create(array $units, array $options): array
    {
        return array_replace(
            [
                'label'          => false,
                'choices'        => $units,
                'placeholder'    => false,
                'error_bubbling' => true,
                'block_prefix'   => 'contao_select_unit',
            ],
            $options,
        );
    }
}
