<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Netzmacht\ContaoFormBundle\Form\DcaForm\Context;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetMapper;
use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetTypeBuilder;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/** Widget mapper of an application which is checked before the mappers of the bundle. */
#[AsTaggedItem(priority: 10)]
final class PrioritizedWidgetMapper implements WidgetMapper
{
    /** {@inheritDoc} */
    #[Override]
    public function supports(string $name, array $config): bool
    {
        return true;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getTypeClass(string $name, array $config): string
    {
        return TextType::class;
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
        return [];
    }

    /** {@inheritDoc} */
    #[Override]
    public function configure(FormBuilderInterface $formType, array $config, Context $context): void
    {
    }
}
