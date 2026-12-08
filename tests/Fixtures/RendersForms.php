<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Contao\CoreBundle\Picker\PickerBuilderInterface;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Netzmacht\Contao\Toolkit\Security\Csrf\CsrfTokenProvider;
use Netzmacht\ContaoFormBundle\Form\Extension\ToggleableFieldsetExtension;
use Netzmacht\ContaoFormBundle\Form\Extension\WidgetClassExtension;
use Netzmacht\ContaoFormBundle\Form\FieldsetType;
use Netzmacht\ContaoFormBundle\Twig\TwigExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bridge\Twig\Form\TwigRendererEngine;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validation;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFunction;

use function dirname;

/**
 * Renders a form by a form theme of the bundle.
 *
 * @psalm-require-extends TestCase
 */
trait RendersForms
{
    /**
     * @param string                              $theme  The form theme.
     * @param callable(FormBuilderInterface):void $build  Adds the fields to the form named "form".
     * @param array<string,mixed>|null            $submit Submitted data, null to render without submitting.
     */
    private function renderForm(string $theme, callable $build, array|null $submit = null): string
    {
        $scopeMatcher = $this->createStub(ScopeMatcher::class);
        $scopeMatcher->method('isBackendRequest')->willReturn($theme === 'contao_backend.html.twig');
        $scopeMatcher->method('isFrontendRequest')->willReturn($theme !== 'contao_backend.html.twig');

        // The picker builder supports every context but "unknown" and links to /contao/picker?context=<context>
        $pickerBuilder = $this->createStub(PickerBuilderInterface::class);
        $pickerBuilder->method('supportsContext')->willReturnCallback(
            static fn (string $context): bool => $context !== 'unknown',
        );
        $pickerBuilder->method('getUrl')->willReturnCallback(
            static fn (string $context): string => '/contao/picker?context=' . $context,
        );

        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addTypeExtension(new WidgetClassExtension($scopeMatcher, $pickerBuilder))
            ->addTypeExtension(new ToggleableFieldsetExtension())
            ->addType(new FieldsetType())
            ->getFormFactory();

        $builder = $formFactory->createNamedBuilder('form', FormType::class);
        $build($builder);

        $form = $builder->getForm();
        if ($submit !== null) {
            $form->submit($submit);
        }

        $twig = new Environment(
            new FilesystemLoader(
                [
                    dirname(__DIR__, 2) . '/vendor/symfony/twig-bridge/Resources/views/Form',
                    dirname(__DIR__, 2) . '/src/Resources/views/form',
                ],
            ),
            ['strict_variables' => true],
        );
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new FormExtension());
        $twig->addExtension(
            new TwigExtension(new CsrfTokenProvider($this->createStub(CsrfTokenManagerInterface::class), 'token')),
        );
        // The backend_icon function of Contao renders the icon as [name]
        $twig->addFunction(
            new TwigFunction(
                'backend_icon',
                static fn (string $icon): string => '[' . $icon . ']',
                ['is_safe' => ['html']],
            ),
        );
        $twig->addRuntimeLoader(
            new FactoryRuntimeLoader(
                [
                    FormRenderer::class => static fn () => new FormRenderer(
                        new TwigRendererEngine([$theme], $twig),
                    ),
                ],
            ),
        );

        return $twig->createTemplate('{{ form_widget(form) }}')->render(['form' => $form->createView()]);
    }
}
