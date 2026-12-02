<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\FormGenerator;

use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\FormFieldModel;

use function is_string;

final class FieldTypeBuilder
{
    /**
     * Form field mappers.
     *
     * @var FormFieldMapper[]
     */
    private array $mappers;

    /**
     * @param FormFieldMapper[]    $mappers         Form field mappers.
     * @param InsertTagParser|null $insertTagParser Replaces the insert tags of the default values. If not given, the
     *                                              insert tags are kept.
     */
    public function __construct(iterable $mappers, private readonly InsertTagParser|null $insertTagParser = null)
    {
        $this->mappers = $mappers;
    }

    /**
     * Check if any mapper supports the form field.
     *
     * @param FormFieldModel $fieldModel The field model.
     */
    public function supports(FormFieldModel $fieldModel): bool
    {
        foreach ($this->mappers as $mapper) {
            if ($mapper->supports($fieldModel)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the form field type.
     *
     * @param FormFieldModel $fieldModel The field model.
     * @param callable       $next       Callback to get the next form field model.
     *
     * @return array<string,mixed>|null
     */
    public function build(FormFieldModel $fieldModel, callable $next): array|null
    {
        foreach ($this->mappers as $mapper) {
            if ($mapper->supports($fieldModel)) {
                return [
                    'name'    => $mapper->getName($fieldModel),
                    'type'    => $mapper->getTypeClass($fieldModel),
                    'options' => $this->replaceInsertTags($fieldModel, $mapper->getOptions($fieldModel, $this, $next)),
                ];
            }
        }

        return null;
    }

    /**
     * Replace the insert tags of the default value like Contao does it for the value of a form field.
     *
     * Only a default value taken from the value of the form field model is replaced.
     *
     * @param FormFieldModel      $fieldModel The field model.
     * @param array<string,mixed> $options    The options of the form type.
     *
     * @return array<string,mixed>
     */
    private function replaceInsertTags(FormFieldModel $fieldModel, array $options): array
    {
        if (
            $this->insertTagParser === null
            || ! is_string($options['data'] ?? null)
            || $options['data'] === ''
            || $options['data'] !== $fieldModel->value
        ) {
            return $options;
        }

        $options['data'] = $this->insertTagParser->replaceInline($options['data']);

        return $options;
    }
}
