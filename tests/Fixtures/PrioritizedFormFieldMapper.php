<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Contao\FormFieldModel;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FormFieldMapper;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Form\Extension\Core\Type\TextType;

/** Form field mapper of an application which is checked before the mappers of the bundle. */
#[AsTaggedItem(priority: 10)]
final class PrioritizedFormFieldMapper implements FormFieldMapper
{
    #[Override]
    public function supports(FormFieldModel $model): bool
    {
        return true;
    }

    #[Override]
    public function getName(FormFieldModel $model): string|null
    {
        return $model->name;
    }

    #[Override]
    public function getTypeClass(FormFieldModel $model): string
    {
        return TextType::class;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(FormFieldModel $model, FieldTypeBuilder $fieldTypeBuilder, callable $next): array
    {
        return [];
    }
}
