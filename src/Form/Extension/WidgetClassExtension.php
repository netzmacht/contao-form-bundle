<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\Extension;

use Contao\CoreBundle\Picker\PickerBuilderInterface;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Override;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_filter;
use function implode;
use function is_array;
use function is_string;

/**
 * This extension adds the option "contaoWidget" to every form type.
 *
 * Keys of the option:
 *  - class, be_class, fe_class: CSS classes of the widget, compiled to the view variable contaoWidget.class
 *  - chosen: Enhance a select menu like eval.chosen of a DCA field
 *  - check_all: Add "select all" to a list of checkboxes (expanded multiple choice)
 *  - color_picker: Add a color picker to a text field like eval.colorpicker of a DCA field
 *  - autogrow: Let a textarea grow with its content, enabled by default
 *  - picker: Add a picker to a text field like eval.dcaPicker of a DCA field (backend only). true opens the link
 *    picker, an array chooses the context and the extras: ['context' => 'file', 'extras' => ['icon' => '…']]
 *
 * The backend form theme renders the dynamic features by the Stimulus controllers of Contao as Contao does.
 */
final class WidgetClassExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
        private readonly PickerBuilderInterface|null $pickerBuilder = null,
    ) {
    }

    /** @inheritDoc */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /**
         * @var array{class: string|null, be_class: string|null, fe_class: string|null, chosen: bool,
         *     check_all: bool, color_picker: bool, autogrow: bool,
         *     picker: bool|array{context?: string, extras?: array<string, mixed>}} $widget
         */
        $widget  = $options['contaoWidget'];
        $classes = [$widget['class']];
        $picker  = $this->picker($widget['picker']);

        if ($this->scopeMatcher->isBackendRequest()) {
            $classes[] = $widget['be_class'];
        }

        if ($this->scopeMatcher->isFrontendRequest()) {
            $classes[] = $widget['fe_class'];
        }

        if ($widget['color_picker']) {
            $classes[] = 'wizard';
        }

        if ($picker !== null) {
            $classes[] = $widget['color_picker'] ? 'dcapicker' : 'wizard dcapicker';
        }

        $view->vars['contaoWidget']['class']        = implode(' ', array_filter($classes));
        $view->vars['contaoWidget']['chosen']       = $widget['chosen'];
        $view->vars['contaoWidget']['check_all']    = $widget['check_all'];
        $view->vars['contaoWidget']['color_picker'] = $widget['color_picker'];
        $view->vars['contaoWidget']['autogrow']     = $widget['autogrow'];
        $view->vars['contaoWidget']['picker']       = $picker;
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setOptions(
            'contaoWidget',
            static function (OptionsResolver $widgetResolver): void {
                $widgetResolver->setDefaults(
                    [
                        'class'        => '',
                        'be_class'     => '',
                        'fe_class'     => '',
                        'chosen'       => false,
                        'check_all'    => false,
                        'color_picker' => false,
                        'autogrow'     => true,
                        'picker'       => false,
                    ],
                );
                $widgetResolver->setAllowedTypes('chosen', 'bool');
                $widgetResolver->setAllowedTypes('check_all', 'bool');
                $widgetResolver->setAllowedTypes('color_picker', 'bool');
                $widgetResolver->setAllowedTypes('autogrow', 'bool');
                $widgetResolver->setAllowedTypes('picker', ['bool', 'array']);
            },
        );
    }

    /** @inheritDoc */
    #[Override]
    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    /**
     * The url and the icon of the picker, null without picker or if the picker does not support the context.
     *
     * @param bool|array{context?: string, extras?: array<string, mixed>} $picker
     *
     * @return array{url: string, icon: string}|null
     */
    private function picker(bool|array $picker): array|null
    {
        if ($picker === false || $this->pickerBuilder === null || ! $this->scopeMatcher->isBackendRequest()) {
            return null;
        }

        $context   = is_array($picker) ? ($picker['context'] ?? 'link') : 'link';
        $extras    = is_array($picker) ? ($picker['extras'] ?? []) : [];
        $providers = is_array($extras['providers'] ?? null) ? $extras['providers'] : null;

        if (! $this->pickerBuilder->supportsContext($context, $providers)) {
            return null;
        }

        return [
            'url'  => $this->pickerBuilder->getUrl($context, $extras),
            'icon' => is_string($extras['icon'] ?? null) ? $extras['icon'] : 'pickpage.svg',
        ];
    }
}
