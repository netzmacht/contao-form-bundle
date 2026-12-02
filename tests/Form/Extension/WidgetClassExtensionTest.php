<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\Extension;

use Contao\CoreBundle\Routing\ScopeMatcher;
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
    public function testDynamicFeaturesAreDisabledByDefault(): void
    {
        $view = $this->formFactory()->create(ChoiceType::class)->createView();

        self::assertFalse($view->vars['contaoWidget']['chosen']);
        self::assertFalse($view->vars['contaoWidget']['check_all']);
        self::assertFalse($view->vars['contaoWidget']['color_picker']);
    }

    public function testPassesTheEnabledFeatures(): void
    {
        $view = $this->formFactory()
            ->create(
                ChoiceType::class,
                null,
                ['contaoWidget' => ['be_class' => 'clr', 'chosen' => true, 'check_all' => true]],
            )
            ->createView();

        self::assertTrue($view->vars['contaoWidget']['chosen']);
        self::assertTrue($view->vars['contaoWidget']['check_all']);
        self::assertSame('clr', $view->vars['contaoWidget']['class']);
    }

    public function testColorPickerAddsWizardClass(): void
    {
        $view = $this->formFactory()
            ->create(TextType::class, null, ['contaoWidget' => ['be_class' => 'w50', 'color_picker' => true]])
            ->createView();

        self::assertTrue($view->vars['contaoWidget']['color_picker']);
        self::assertSame('w50 wizard', $view->vars['contaoWidget']['class']);
    }

    public function testAutogrowIsEnabledByDefault(): void
    {
        self::assertTrue(
            $this->formFactory()->create(TextareaType::class)->createView()->vars['contaoWidget']['autogrow'],
        );
        self::assertFalse(
            $this->formFactory()
                ->create(TextareaType::class, null, ['contaoWidget' => ['autogrow' => false]])
                ->createView()
                ->vars['contaoWidget']['autogrow'],
        );
    }

    public function testRejectsNonBooleanFlags(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->formFactory()->create(ChoiceType::class, null, ['contaoWidget' => ['chosen' => 'yes']]);
    }

    private function formFactory(): FormFactoryInterface
    {
        $scopeMatcher = $this->createStub(ScopeMatcher::class);
        $scopeMatcher->method('isBackendRequest')->willReturn(true);

        return Forms::createFormFactoryBuilder()
            ->addTypeExtension(new WidgetClassExtension($scopeMatcher))
            ->getFormFactory();
    }
}
