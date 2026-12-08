<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormTypeInterface;

use function is_array;
use function is_string;

/**
 * Class TextWidgetMapper maps the text widget to the TextType
 */
final class TextWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The type class.
     */
    protected string $widgetType = 'text';

    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = TextType::class;

    /**
     * Mapping of rgxp to form type.
     *
     * @var array<string,class-string<FormTypeInterface>>
     */
    private static array $mapping = [
        'digit' => NumberType::class,
        'date'  => DateType::class,
        'time'  => TimeType::class,
        'datim' => DateTimeType::class,
        'email' => EmailType::class,
        'url'   => UrlType::class,
    ];

    /** {@inheritDoc} */
    #[Override]
    public function getTypeClass(string $name, array $config): string
    {
        $rgxp = $config['eval']['rgxp'] ?? null;
        if (is_string($rgxp) && isset(static::$mapping[$rgxp])) {
            return static::$mapping[$rgxp];
        }

        return parent::getTypeClass($name, $config);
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

        // Color picker like eval.colorpicker of the Contao backend
        $options['contaoWidget']['color_picker'] = (bool) ($config['eval']['colorpicker'] ?? false);

        // Picker like eval.dcaPicker of the Contao backend
        $options['contaoWidget']['picker'] = $this->picker($config['eval']['dcaPicker'] ?? false);

        return $options;
    }

    /**
     * Contao keeps the context among the extras of eval.dcaPicker, the option picker separates them.
     *
     * @return bool|array{context: string, extras: array<array-key, mixed>}
     */
    private function picker(mixed $dcaPicker): bool|array
    {
        if (! is_array($dcaPicker)) {
            return $dcaPicker === true;
        }

        $context = is_string($dcaPicker['context'] ?? null) ? $dcaPicker['context'] : 'link';
        unset($dcaPicker['context']);

        return ['context' => $context, 'extras' => $dcaPicker];
    }
}
