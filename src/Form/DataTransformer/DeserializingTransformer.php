<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DataTransformer;

use Contao\StringUtil;
use Override;
use Symfony\Component\Form\DataTransformerInterface;

use function is_string;

/**
 * Deserializes a value stored serialized by Contao, e.g. the value of a record. The submitted value is kept as array.
 *
 * @implements DataTransformerInterface<mixed, mixed>
 */
final class DeserializingTransformer implements DataTransformerInterface
{
    #[Override]
    public function transform(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if ($value === '') {
            return null;
        }

        return StringUtil::deserialize($value, true);
    }

    #[Override]
    public function reverseTransform(mixed $value): mixed
    {
        return $value;
    }
}
