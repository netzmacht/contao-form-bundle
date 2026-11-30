<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Class TextareaWidgetMapper maps the textarea widget to the TextareaType
 */
final class TextareaWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The type class.
     */
    protected string $widgetType = 'textarea';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = TextareaType::class;

    /** {@inheritDoc} */
    public function __construct(ContaoFramework $framework)
    {
        parent::__construct($framework);

        $this->attributes['rows'] = true;
        $this->attributes['cols'] = true;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(
        string $name,
        array $config,
        Context $context,
        WidgetTypeBuilder $fieldTypeBuilder,
        callable $next,
    ): array {
        $options = parent::getOptions($name, $config, $context, $fieldTypeBuilder, $next);

        // The textarea grows with its content unless eval.autogrow is false, like in the Contao backend
        $options['contaoWidget']['autogrow'] = (bool) ($config['eval']['autogrow'] ?? true);

        return $options;
    }
}
