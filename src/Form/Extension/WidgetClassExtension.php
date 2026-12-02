<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\Extension;

use Netzmacht\Contao\Toolkit\Routing\RequestScopeMatcher;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use Override;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function array_filter;
use function implode;

/**
 * This extension adds the option "contaoWidget" to every form type.
 *
 * Keys of the option:
 *  - class, be_class, fe_class: CSS classes of the widget, compiled to the view variable contaoWidget.class
 *  - chosen: Enhance a select menu like eval.chosen of a DCA field
 *  - check_all: Add "select all" to a list of checkboxes (expanded multiple choice)
 *  - color_picker: Add a color picker to a text field like eval.colorpicker of a DCA field
 *  - autogrow: Let a textarea grow with its content, enabled by default
 *
 * The backend form theme renders the dynamic features as Contao does. The view variables chosen and check_all are
 * "stimulus", "legacy" or false, color_picker and autogrow are false if the installed Contao version lacks them.
 * row_wizard tells whether the contao--row-wizard controller of the list and key value wizards is available.
 */
final class WidgetClassExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly RequestScopeMatcher $scopeMatcher,
        private readonly BackendFeatures $features,
    ) {
    }

    /** @inheritDoc */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /**
         * @var array{class: string|null, be_class: string|null, fe_class: string|null, chosen: bool,
         *     check_all: bool, color_picker: bool, autogrow: bool} $widget
         */
        $widget      = $options['contaoWidget'];
        $classes     = [$widget['class']];
        $colorPicker = $widget['color_picker'] && $this->features->colorPicker();

        if ($this->scopeMatcher->isBackendRequest()) {
            $classes[] = $widget['be_class'];
        }

        if ($this->scopeMatcher->isFrontendRequest()) {
            $classes[] = $widget['fe_class'];
        }

        if ($colorPicker) {
            $classes[] = 'wizard';
        }

        $view->vars['contaoWidget']['class']        = implode(' ', array_filter($classes));
        $view->vars['contaoWidget']['chosen']       = $this->mode($widget['chosen'], $this->features->choices());
        $view->vars['contaoWidget']['check_all']    = $this->mode($widget['check_all'], $this->features->checkAll());
        $view->vars['contaoWidget']['color_picker'] = $colorPicker;
        $view->vars['contaoWidget']['autogrow']     = $widget['autogrow'] && $this->features->textareaAutogrow();
        $view->vars['contaoWidget']['row_wizard']   = $this->features->rowWizard();
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault(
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
                    ],
                );
                $widgetResolver->setAllowedTypes('chosen', 'bool');
                $widgetResolver->setAllowedTypes('check_all', 'bool');
                $widgetResolver->setAllowedTypes('color_picker', 'bool');
                $widgetResolver->setAllowedTypes('autogrow', 'bool');
            },
        );
    }

    /** @inheritDoc */
    #[Override]
    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    /** @return 'stimulus'|'legacy'|false */
    private function mode(bool $enabled, bool $stimulus): string|false
    {
        if (! $enabled) {
            return false;
        }

        return $stimulus ? 'stimulus' : 'legacy';
    }
}
