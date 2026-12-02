<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Validator\Constraints;

use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

/**
 * Validates an uploaded file like the upload field of the Contao form generator.
 *
 * The size and the extension of the file are validated by the File constraint. This constraint covers the checks
 * of Contao which the File constraint lacks: the file name, the maximum image size and the sanitizing of SVG files.
 */
final class Upload extends Constraint
{
    /**
     * @param int               $maxImageWidth  Maximum width of an image in pixels, 0 for no limit.
     * @param int               $maxImageHeight Maximum height of an image in pixels, 0 for no limit.
     * @param list<string>|null $groups         The validation groups.
     * @param mixed             $payload        Domain-specific data attached to a constraint.
     */
    #[HasNamedArguments]
    public function __construct(
        public readonly int $maxImageWidth = 0,
        public readonly int $maxImageHeight = 0,
        array|null $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
    }
}
