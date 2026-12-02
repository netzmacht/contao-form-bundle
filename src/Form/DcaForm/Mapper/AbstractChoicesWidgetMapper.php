<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\DcaForm\Mapper;

use Assert\AssertionFailedException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\Contao\Toolkit\Callback\Invoker as CallbackInvoker;
use Netzmacht\ContaoFormBundle\Form\DcaForm\ChoiceOptions;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Class AbstractChoicesWidgetMapper is a base class for widgets being mapped to the symfony form ChoiceType
 *
 * @psalm-suppress PropertyNotSetInConstructor
 */
abstract class AbstractChoicesWidgetMapper extends AbstractWidgetMapper
{
    /**
     * The type class.
     *
     * @var class-string<FormTypeInterface>
     */
    protected string $typeClass = ChoiceType::class;

    /**
     * Multiple. If null, the value is read from the model.
     */
    protected bool|null $multiple = null;

    /**
     * Display the choices expanded.
     */
    protected bool $expanded = true;

    /**
     * @param ContaoFramework $framework       Contao framework.
     * @param CallbackInvoker $callbackInvoker Callback invoker.
     *
     * @throws AssertionFailedException When type class or field type is not given.
     */
    public function __construct(ContaoFramework $framework, private readonly CallbackInvoker $callbackInvoker)
    {
        parent::__construct($framework);

        $this->options['maxlength'] = false;
        $this->options['minlength'] = false;
        $this->options['rgxp']      = false;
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

        $options['multiple']    = $this->multiple ?? (bool) ($config['eval']['multiple'] ?? false);
        $options['expanded']    = $this->expanded;
        $options['placeholder'] = false;

        if (! empty($config['eval']['includeBlankOption'])) {
            $options['placeholder'] = ($config['eval']['blankOptionLabel'] ?? '-');
        }

        return $this->parseOptionsConfig($name, $options, $config, $context);
    }

    /**
     * Build the choices, see ChoiceOptions.
     *
     * @param string              $name    Field name.
     * @param array<string,mixed> $options Form type options.
     * @param array<string,mixed> $config  Widget configuration.
     * @param Context             $context Data container context.
     *
     * @return array<string,mixed>
     */
    protected function parseOptionsConfig(string $name, array $options, array $config, Context $context): array
    {
        return (new ChoiceOptions($this->callbackInvoker))->apply($name, $options, $config, $context);
    }
}
