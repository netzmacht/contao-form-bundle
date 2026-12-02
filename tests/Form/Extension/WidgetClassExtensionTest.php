<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\Extension;

use Netzmacht\Contao\Toolkit\Routing\RequestScopeMatcher;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use Netzmacht\ContaoFormBundle\Form\Extension\WidgetClassExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class WidgetClassExtensionTest extends TestCase
{
    public function testPassesWhetherTheRowWizardControllerIsAvailable(): void
    {
        self::assertTrue(
            $this->formFactory('5.6.0.0')->create(ChoiceType::class)->createView()->vars['contaoWidget']['row_wizard'],
        );
        self::assertFalse(
            $this->formFactory('5.5.0.0')->create(ChoiceType::class)->createView()->vars['contaoWidget']['row_wizard'],
        );
    }

    public function testDynamicFeaturesAreDisabledByDefault(): void
    {
        $view = $this->formFactory('5.7.0.0')->create(ChoiceType::class)->createView();

        self::assertFalse($view->vars['contaoWidget']['chosen']);
        self::assertFalse($view->vars['contaoWidget']['check_all']);
        self::assertFalse($view->vars['contaoWidget']['color_picker']);
    }

    public function testUsesStimulusControllersOfCurrentContao(): void
    {
        $view = $this->formFactory('5.7.0.0')
            ->create(
                ChoiceType::class,
                null,
                ['contaoWidget' => ['be_class' => 'clr', 'chosen' => true, 'check_all' => true]],
            )
            ->createView();

        self::assertSame('stimulus', $view->vars['contaoWidget']['chosen']);
        self::assertSame('stimulus', $view->vars['contaoWidget']['check_all']);
        self::assertSame('clr', $view->vars['contaoWidget']['class']);
    }

    public function testFallsBackToLegacyScriptsOfContao53(): void
    {
        $view = $this->formFactory('5.3.42.0')
            ->create(ChoiceType::class, null, ['contaoWidget' => ['chosen' => true, 'check_all' => true]])
            ->createView();

        self::assertSame('legacy', $view->vars['contaoWidget']['chosen']);
        self::assertSame('legacy', $view->vars['contaoWidget']['check_all']);
    }

    public function testColorPickerAddsWizardClassIfAvailable(): void
    {
        $options = ['contaoWidget' => ['be_class' => 'w50', 'color_picker' => true]];

        $current = $this->formFactory('5.5.0.0')->create(TextType::class, null, $options)->createView();
        $legacy  = $this->formFactory('5.4.14.0')->create(TextType::class, null, $options)->createView();

        self::assertTrue($current->vars['contaoWidget']['color_picker']);
        self::assertSame('w50 wizard', $current->vars['contaoWidget']['class']);
        self::assertFalse($legacy->vars['contaoWidget']['color_picker']);
        self::assertSame('w50', $legacy->vars['contaoWidget']['class']);
    }

    public function testAutogrowIsEnabledByDefaultSinceContao57(): void
    {
        self::assertTrue(
            $this->formFactory('5.7.0.0')->create(TextareaType::class)->createView()->vars['contaoWidget']['autogrow'],
        );
        self::assertFalse(
            $this->formFactory('5.6.11.0')->create(TextareaType::class)->createView()->vars['contaoWidget']['autogrow'],
        );
        self::assertFalse(
            $this->formFactory('5.7.0.0')
                ->create(TextareaType::class, null, ['contaoWidget' => ['autogrow' => false]])
                ->createView()
                ->vars['contaoWidget']['autogrow'],
        );
    }

    public function testRejectsNonBooleanFlags(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->formFactory('5.7.0.0')->create(ChoiceType::class, null, ['contaoWidget' => ['chosen' => 'yes']]);
    }

    private function formFactory(string $contaoVersion): FormFactoryInterface
    {
        $scopeMatcher = $this->createStub(RequestScopeMatcher::class);
        $scopeMatcher->method('isBackendRequest')->willReturn(true);

        return Forms::createFormFactoryBuilder()
            ->addTypeExtension(new WidgetClassExtension($scopeMatcher, new BackendFeatures($contaoVersion)))
            ->getFormFactory();
    }
}
