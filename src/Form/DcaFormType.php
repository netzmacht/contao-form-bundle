<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Closure;
use Netzmacht\Contao\Toolkit\Dca\DcaManager;
use Netzmacht\Contao\Toolkit\Dca\Definition;
use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use RuntimeException;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_key_exists;
use function current;
use function is_array;
use function key;
use function next;
use function sprintf;

final class DcaFormType extends AbstractType
{
    /**
     * @param DcaManager        $dcaManager  Data container manager.
     * @param WidgetTypeBuilder $typeBuilder Field type builder.
     */
    public function __construct(
        private readonly DcaManager $dcaManager,
        private readonly WidgetTypeBuilder $typeBuilder,
    ) {
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired(['dataContainer'])
            ->setDefaults(
                [
                    'formatter' => null,
                    'driver'    => null,
                    'fields'    => null,
                    'callback'  => null,
                ],
            )
            ->setAllowedTypes('fields', ['string[]', 'null'])
            ->setAllowedTypes('callback', ['callable', 'null']);
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['dataContainer'] instanceof Definition) {
            $definition = $options['dataContainer'];
        } else {
            $definition = $this->dcaManager->getDefinition($options['dataContainer']);
        }

        $context = new Context(
            $definition,
            $options['formatter'] ?: $this->dcaManager->getFormatter($definition->getName()),
            $options['driver'],
        );

        $fields = $this->getFieldConfigs($definition, $options);
        $next   = $this->createNextCallback($fields);

        while (($formField = $next())) {
            $this->typeBuilder->build($formField[0], $formField[1], $context, $next, $builder);
        }

        $defaults = $this->getDefaultValues($fields, $builder, $context);
        if ($defaults === []) {
            return;
        }

        // Like Contao for a new record, the default values are used if the form is created without data
        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            static function (FormEvent $event) use ($defaults): void {
                if ($event->getData() !== null) {
                    return;
                }

                $event->setData($defaults);
            },
        );
    }

    /**
     * Get the default values of the fields added to the form. A closure is called with the data container driver.
     *
     * @param array<string,array<string,mixed>> $fields  The field configurations.
     * @param FormBuilderInterface              $builder The form builder.
     * @param Context                           $context The data container context.
     *
     * @return array<string,mixed>
     */
    private function getDefaultValues(array $fields, FormBuilderInterface $builder, Context $context): array
    {
        $defaults = [];

        foreach ($fields as $name => $config) {
            if (! array_key_exists('default', $config) || ! $builder->has($name)) {
                continue;
            }

            $default = $config['default'];
            if ($default instanceof Closure) {
                $default = $default($context->getDriver());
            }

            $defaults[$name] = $default;
        }

        return $defaults;
    }

    /**
     * Get the fields configurations.
     *
     * @param Definition          $definition The given definition.
     * @param array<string,mixed> $options    The given options.
     *
     * @return array<string,mixed>
     *
     * @throws RuntimeException When a given field is not defined in the data container.
     */
    private function getFieldConfigs(Definition $definition, array $options): array
    {
        if ($options['fields']) {
            $fields = [];

            foreach ($options['fields'] as $name) {
                $config = $definition->get(['fields', $name]);
                if (! is_array($config)) {
                    throw new RuntimeException(
                        sprintf('Field "%s" is not defined in data container "%s"', $name, $definition->getName()),
                    );
                }

                $fields[$name] = $config;
            }

            return $fields;
        }

        $fields = $definition->get('fields') ?: [];
        if (! $options['callback']) {
            return $fields;
        }

        $filtered = [];
        foreach ($fields as $name => $config) {
            $config = $options['callback']($config, $name);
            if (! $config) {
                continue;
            }

            $filtered[$name] = $config;
        }

        return $filtered;
    }

    /**
     * Crate the next callback.
     *
     * @param array<string,array<string,mixed>> $formFields Form fields array.
     */
    private function createNextCallback(array &$formFields): callable
    {
        // phpcs:ignore SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition.NullTypeHintNotOnLastPosition
        /** @psalm-param null|callable(): bool $condition */

        return static function (callable|null $condition = null) use (&$formFields) {
            $current = current($formFields);

            if ($current === false) {
                return null;
            }

            if ($condition === null || $condition($current)) {
                $key = key($formFields);
                next($formFields);

                return [$key, $current];
            }

            return null;
        };
    }
}
