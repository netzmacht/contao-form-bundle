<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\Extension;

use Contao\Backend;
use Contao\BackendTemplate;
use Contao\CoreBundle\Picker\PickerBuilderInterface;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Override;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_pad;
use function explode;
use function implode;
use function is_callable;

/**
 * Class RichTextExtension enables RTE support in Contao backend scope
 */
final class RichTextExtension extends AbstractTypeExtension
{
    /**
     * @param PickerBuilderInterface $pickerBuilder Picker builder.
     * @param ScopeMatcher           $scopeMatcher  Scope matcher.
     */
    public function __construct(
        private readonly PickerBuilderInterface $pickerBuilder,
        private readonly ScopeMatcher $scopeMatcher,
    ) {
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['rte'] === false || ! $this->scopeMatcher->isBackendRequest()) {
            $view->vars['rte'] = '';

            return;
        }

        [$file, $type] = array_pad(explode('|', $options['rte'], 2), 2, '');

        $fileBrowserTypes = [];
        foreach (['file' => 'image', 'link' => 'file'] as $context => $fileBrowserType) {
            if (! $this->pickerBuilder->supportsContext($context)) {
                continue;
            }

            $fileBrowserTypes[] = $fileBrowserType;
        }

        $template = new BackendTemplate('be_' . $file);
        $template->setData(
            [
                'selector'         => $view->vars['id'],
                'type'             => $type,
                'fileBrowserTypes' => implode(' ', $fileBrowserTypes),
                'source'           => $options['rte_source'],
                'readonly'         => (bool) ($view->vars['attr']['readonly'] ?? false),
                'enableAce'        => $GLOBALS['TL_CONFIG']['useCE'] ?? false,
                'aceType'          => Backend::getAceType($type),
            ] + $this->getRichTextEditorData(),
        );

        $view->vars['rte'] = $template->parse();
    }

    /**
     * Get the data of the rich text editor like Contao: HugeRTE since Contao 6, TinyMCE and the backend theme before.
     *
     * @return array<string,mixed>
     *
     * @SuppressWarnings(PHPMD.Superglobals)
     */
    private function getRichTextEditorData(): array
    {
        $enabled = $GLOBALS['TL_CONFIG']['useRTE'] ?? false;

        $hugeRteLanguage = [Backend::class, 'getHugeRteLanguage'];
        if (is_callable($hugeRteLanguage)) {
            return ['enableHugeRte' => $enabled, 'hugeRteLanguage' => $hugeRteLanguage()];
        }

        $tinyMceLanguage = [Backend::class, 'getTinyMceLanguage'];
        $theme           = [Backend::class, 'getTheme'];

        return [
            'theme'           => is_callable($theme) ? $theme() : null,
            'enableTinyMce'   => $enabled,
            'tinyMceLanguage' => is_callable($tinyMceLanguage) ? $tinyMceLanguage() : null,
        ];
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('rte', false);
        $resolver->setDefault('rte_source', '');
    }

    /** @inheritDoc */
    #[Override]
    public static function getExtendedTypes(): iterable
    {
        return [TextareaType::class];
    }
}
