<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Validator\Constraints;

use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

/** Validates the payload of an Altcha widget by the Altcha service of Contao (Contao 5.4+). */
final class Altcha extends Constraint
{
    /**
     * @param list<string>|null $groups  The validation groups.
     * @param mixed             $payload Domain-specific data attached to a constraint.
     */
    #[HasNamedArguments]
    public function __construct(array|null $groups = null, mixed $payload = null)
    {
        parent::__construct(null, $groups, $payload);
    }
}
