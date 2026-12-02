<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper;

use Contao\FormFieldModel;
use Contao\StringUtil;
use Netzmacht\ContaoFormBundle\Form\AltchaType;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FormFieldMapper;
use Override;

use function in_array;

/**
 * Maps the altcha form field of the form generator (Contao 5.4+) to the AltchaType.
 */
final class AltchaFieldMapper implements FormFieldMapper
{
    #[Override]
    public function supports(FormFieldModel $model): bool
    {
        return $model->type === 'altcha';
    }

    #[Override]
    public function getName(FormFieldModel $model): string|null
    {
        return $model->name ?: 'altcha_' . $model->id;
    }

    #[Override]
    public function getTypeClass(FormFieldModel $model): string
    {
        return AltchaType::class;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(FormFieldModel $model, FieldTypeBuilder $fieldTypeBuilder, callable $next): array
    {
        return [
            'label'       => StringUtil::decodeEntities($model->label),
            'attr'        => $model->class ? ['class' => $model->class] : [],
            'auto'        => in_array($model->altchaAuto, ['onfocus', 'onsubmit'], true) ? $model->altchaAuto : null,
            'hide_logo'   => (bool) $model->altchaHideLogo,
            'hide_footer' => (bool) $model->altchaHideFooter,
            'floating'    => (bool) $model->altchaFloating,
        ];
    }
}
