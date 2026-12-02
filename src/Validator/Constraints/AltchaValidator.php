<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Validator\Constraints;

use Contao\CoreBundle\Altcha\Altcha as ContaoAltcha;
use InvalidArgumentException;
use JsonException;
use Override;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Contracts\Translation\TranslatorInterface;

use function is_string;

/**
 * Validates the payload of an Altcha widget like the altcha form field of Contao.
 *
 * The Altcha service of Contao is internal, Contao provides no public API for it. Its form field uses it as well. A
 * change of the service in a later Contao version might require an update of this validator.
 *
 * @psalm-suppress PropertyNotSetInConstructor - $context is declared and initialized by the parent class
 */
final class AltchaValidator extends ConstraintValidator
{
    /**
     * @param ContaoAltcha        $altcha     The Altcha service of Contao.
     * @param TranslatorInterface $translator The translator.
     */
    public function __construct(
        private readonly ContaoAltcha $altcha,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (! $constraint instanceof Altcha) {
            throw new UnexpectedTypeException($constraint, Altcha::class);
        }

        if ($this->isValid($value)) {
            return;
        }

        $this->context
            ->buildViolation($this->translator->trans('ERR.altchaVerificationFailed', [], 'contao_default'))
            ->addViolation();
    }

    /**
     * Check the payload. A malformed payload is invalid.
     *
     * @param mixed $value The submitted payload.
     */
    private function isValid(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        try {
            /** @psalm-suppress InternalMethod - Contao provides no public API for Altcha, see the class comment */
            return $this->altcha->validate($value);
        } catch (InvalidArgumentException | JsonException) {
            return false;
        }
    }
}
