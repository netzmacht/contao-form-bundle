<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\DependencyInjection;

use Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FormFieldMapper;
use Override;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

use function dirname;

final class NetzmachtContaoFormExtension extends Extension
{
    /** {@inheritDoc} */
    #[Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader(
            $container,
            new FileLocator(dirname(__DIR__) . '/Resources/config'),
        );

        $loader->load('services.yaml');
        $loader->load('form_generator.yaml');
        $loader->load('dca_form.yaml');

        // Mappers of an application are registered by implementing the interface. The mappers are checked by their
        // priority (#[AsTaggedItem(priority: 10)] or the priority of the tag), the first supporting one is used. The
        // mappers of this bundle have the priority 0.
        $container
            ->registerForAutoconfiguration(FormFieldMapper::class)
            ->addTag('netzmacht.contao_form.form_generator.mapper');
        $container
            ->registerForAutoconfiguration(WidgetMapper::class)
            ->addTag('netzmacht.contao_form.dca_form.mapper');
    }
}
