<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper;

use Assert\AssertionFailedException;
use Contao\FormFieldModel;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Override;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Validator\Constraints\Range;

use function is_numeric;
use function str_contains;

/**
 * Maps the range form field to the RangeType.
 *
 * Like Contao, minval, maxval and step are rendered as attributes. Unlike Contao, the range is validated on the server
 * as well, which also rejects a non-numeric value.
 */
final class RangeFieldMapper extends AbstractFieldMapper
{
    /**
     * The form field type.
     */
    protected string $fieldType = 'range';

    /**
     * The type class.
     */
    protected string $typeClass = RangeType::class;

    /** @throws AssertionFailedException When mapper is misconfigured. */
    public function __construct()
    {
        parent::__construct();

        $this->options['minlength'] = false;
        $this->options['maxlength'] = false;
        $this->options['rgxp']      = false;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(FormFieldModel $model, FieldTypeBuilder $fieldTypeBuilder, callable $next): array
    {
        $options = parent::getOptions($model, $fieldTypeBuilder, $next);
        $min     = $this->toNumber($model->minval);
        $max     = $this->toNumber($model->maxval);

        if ($min !== null) {
            $options['attr']['min'] = $model->minval;
        }

        if ($max !== null) {
            $options['attr']['max'] = $model->maxval;
        }

        if ($this->toNumber($model->step) > 0) {
            $options['attr']['step'] = $model->step;
        }

        if ($min !== null || $max !== null) {
            $options['constraints'][] = new Range(min: $min, max: $max);
        }

        return $options;
    }

    /**
     * Convert a numeric value of the form field model to a number, null if it is not numeric.
     *
     * @param mixed $value The value.
     */
    private function toNumber(mixed $value): int|float|null
    {
        if (! is_numeric($value)) {
            return null;
        }

        return str_contains((string) $value, '.') ? (float) $value : (int) $value;
    }
}
