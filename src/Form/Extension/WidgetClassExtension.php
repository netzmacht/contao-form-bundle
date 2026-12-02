<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\Extension;

use Contao\CoreBundle\Routing\ScopeMatcher;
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
 * The backend form theme renders the dynamic features by the Stimulus controllers of Contao as Contao does.
 */
final class WidgetClassExtension extends AbstractTypeExtension
{
    public function __construct(private readonly ScopeMatcher $scopeMatcher)
    {
    }

    /** @inheritDoc */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /**
         * @var array{class: string|null, be_class: string|null, fe_class: string|null, chosen: bool,
         *     check_all: bool, color_picker: bool, autogrow: bool} $widget
         */
        $widget  = $options['contaoWidget'];
        $classes = [$widget['class']];

        if ($this->scopeMatcher->isBackendRequest()) {
            $classes[] = $widget['be_class'];
        }

        if ($this->scopeMatcher->isFrontendRequest()) {
            $classes[] = $widget['fe_class'];
        }

        if ($widget['color_picker']) {
            $classes[] = 'wizard';
        }

        $view->vars['contaoWidget']['class']        = implode(' ', array_filter($classes));
        $view->vars['contaoWidget']['chosen']       = $widget['chosen'];
        $view->vars['contaoWidget']['check_all']    = $widget['check_all'];
        $view->vars['contaoWidget']['color_picker'] = $widget['color_picker'];
        $view->vars['contaoWidget']['autogrow']     = $widget['autogrow'];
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
}
