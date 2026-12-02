<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Resources;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Netzmacht\Contao\Toolkit\Routing\RequestScopeMatcher;
use Netzmacht\Contao\Toolkit\Security\Csrf\CsrfTokenProvider;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use Netzmacht\ContaoFormBundle\Form\Extension\ToggleableFieldsetExtension;
use Netzmacht\ContaoFormBundle\Form\Extension\WidgetClassExtension;
use Netzmacht\ContaoFormBundle\Form\FieldsetType;
use Netzmacht\ContaoFormBundle\Form\InputUnitType;
use Netzmacht\ContaoFormBundle\Form\KeyValueWizardType;
use Netzmacht\ContaoFormBundle\Form\ListWizardType;
use Netzmacht\ContaoFormBundle\Form\TrblType;
use Netzmacht\ContaoFormBundle\Twig\TwigExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bridge\Twig\Form\TwigRendererEngine;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

use function dirname;
use function substr_count;

final class BackendThemeTest extends TestCase
{
    public function testRendersHelpTextOfSymfonysHelpOption(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class, ['help' => 'Enter your name']);
            $builder->add('other', TextType::class);
        });

        self::assertSame(1, substr_count($html, '<p class="tl_help tl_tip">'));
        self::assertStringContainsString('<p class="tl_help tl_tip">Enter your name</p>', $html);
    }

    public function testRendersInputUnitLikeContao(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('size', InputUnitType::class, ['units' => ['px' => 'px', 'em' => 'em']]);
        });

        self::assertMatchesRegularExpression(
            '/<input type="text"[^>]* name="form\\[size]\\[value]"[^>]* class="tl_text_unit"/',
            $html,
        );
        self::assertMatchesRegularExpression(
            '/<select[^>]* name="form\\[size]\\[unit]"[^>]* class="tl_select_unit"/',
            $html,
        );
        self::assertStringNotContainsString('tl_text"', $html);
    }

    public function testRendersTrblLikeContao(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('margin', TrblType::class, ['units' => ['px' => 'px']]);
        });

        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            self::assertStringContainsString('class="tl_text_trbl trbl_' . $side . '"', $html);
        }

        self::assertStringContainsString('class="tl_select_unit"', $html);
    }

    public function testRendersListWizardWithRowWizardController(): void
    {
        $html = $this->render('5.6.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('list', ListWizardType::class, ['data' => ['a', 'b']]);
        });

        self::assertStringContainsString(
            'class="tl_listwizard" data-controller="contao--row-wizard contao--sortable"',
            $html,
        );
        self::assertStringContainsString('data-contao--row-wizard-name-value="form[list]"', $html);
        self::assertSame(2, substr_count($html, '<li data-contao--row-wizard-target="row">'));
        self::assertStringContainsString('name="form[list][1]"', $html);
        self::assertStringContainsString('data-action="contao--row-wizard#copy contao--scroll-offset#store"', $html);
        self::assertStringContainsString('[copy.svg]', $html);
    }

    public function testRendersOneRowOfAnEmptyListWizard(): void
    {
        $html = $this->render('5.6.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('list', ListWizardType::class);
        });

        self::assertSame(1, substr_count($html, '<li data-contao--row-wizard-target="row">'));
        self::assertStringContainsString('name="form[list][0]"', $html);
        self::assertStringNotContainsString('__name__', $html);
    }

    public function testRendersListWizardWithAnEmptyRowBeforeContao56(): void
    {
        $html = $this->render('5.5.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('list', ListWizardType::class, ['data' => ['a']]);
        });

        self::assertStringNotContainsString('contao--row-wizard', $html);
        self::assertStringContainsString('name="form[list][0]"', $html);
        self::assertStringContainsString('name="form[list][1]"', $html);
        self::assertStringNotContainsString('[copy.svg]', $html);
    }

    public function testRendersKeyValueWizardWithRowWizardController(): void
    {
        $html = $this->render('5.6.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add(
                'pairs',
                KeyValueWizardType::class,
                ['data' => [['key' => 'a', 'value' => '1']], 'key_label' => 'Name'],
            );
        });

        self::assertStringContainsString('class="tl_key_value_wizard" data-controller="contao--row-wizard"', $html);
        self::assertStringContainsString('data-contao--row-wizard-name-value="form[pairs]"', $html);
        self::assertStringContainsString('<th>Name</th>', $html);
        self::assertStringContainsString('name="form[pairs][0][key]"', $html);
        self::assertStringContainsString('name="form[pairs][0][value]"', $html);
    }

    public function testRendersChoicesControllerForChosenSelect(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add(
                'member',
                ChoiceType::class,
                ['choices' => ['A' => 'a'], 'contaoWidget' => ['chosen' => true]],
            );
        });

        self::assertStringContainsString('<div class="tl_select_wrapper" data-controller="contao--choices">', $html);
        self::assertStringNotContainsString('tl_chosen', $html);
    }

    public function testRendersLegacyChosenClassBeforeContao55(): void
    {
        $html = $this->render('5.4.14.0', static function (FormBuilderInterface $builder): void {
            $builder->add(
                'member',
                ChoiceType::class,
                ['choices' => ['A' => 'a'], 'contaoWidget' => ['chosen' => true]],
            );
        });

        self::assertStringContainsString('class="tl_select tl_chosen"', $html);
        self::assertStringNotContainsString('contao--choices', $html);
    }

    public function testRendersCheckAllController(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('groups', ChoiceType::class, [
                'choices'      => ['A' => 'a', 'B' => 'b'],
                'multiple'     => true,
                'expanded'     => true,
                'contaoWidget' => ['check_all' => true],
            ]);
        });

        self::assertStringContainsString('data-controller="contao--check-all"', $html);
        self::assertStringContainsString('contao--check-all#toggleAll', $html);
        self::assertStringContainsString('data-contao--check-all-target="input"', $html);
        self::assertStringContainsString(
            'data-action="contao--check-all#toggleInput focus-&gt;contao--scroll-offset#store"',
            $html,
        );
    }

    public function testRendersLegacyCheckAllBeforeContao57(): void
    {
        $html = $this->render('5.6.11.0', static function (FormBuilderInterface $builder): void {
            $builder->add('groups', ChoiceType::class, [
                'choices'      => ['A' => 'a'],
                'multiple'     => true,
                'expanded'     => true,
                'contaoWidget' => ['check_all' => true],
            ]);
        });

        self::assertStringContainsString('onclick="Backend.toggleCheckboxGroup(this, \'ctrl_form_groups\')"', $html);
        self::assertStringContainsString('<fieldset id="ctrl_form_groups" class="tl_checkbox_container">', $html);
        self::assertStringNotContainsString('contao--check-all', $html);
    }

    public function testRendersColorPicker(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('color', TextType::class, ['contaoWidget' => ['color_picker' => true]]);
        });

        self::assertStringContainsString('class="widget wizard" data-controller="contao--color-picker"', $html);
        self::assertStringContainsString('data-contao--color-picker-target="input"', $html);
        self::assertStringContainsString('<div data-contao--color-picker-target="button"></div>', $html);
    }

    public function testRendersAutogrowTextarea(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('note', TextareaType::class);
        });

        self::assertStringContainsString('data-controller="contao--textarea-autogrow"', $html);
        self::assertStringNotContainsString('rows=', $html);
    }

    public function testKeepsTextareaBeforeContao57(): void
    {
        $html = $this->render('5.6.11.0', static function (FormBuilderInterface $builder): void {
            $builder->add('note', TextareaType::class);
        });

        self::assertStringNotContainsString('autogrow', $html);
    }

    public function testRendersToggleFieldsetController(): void
    {
        $html = $this->render('5.3.42.0', static function (FormBuilderInterface $builder): void {
            $builder->add('details', FieldsetType::class, [
                'legend'     => 'Details',
                'toggleable' => true,
                'fields'     => static function (FormBuilderInterface $builder): void {
                    $builder->add('title', TextType::class);
                },
            ]);
        });

        self::assertStringContainsString('data-controller="contao--toggle-fieldset"', $html);
        self::assertStringContainsString('data-contao--toggle-fieldset-id-value="form_details"', $html);
        self::assertStringContainsString('data-contao--toggle-fieldset-table-value="form"', $html);
        self::assertStringContainsString(
            '<legend><button type="button" data-action="contao--toggle-fieldset#toggle">Details</button></legend>',
            $html,
        );
        self::assertStringNotContainsString('AjaxRequest.toggleFieldset', $html);
    }

    public function testStoresScrollOffsetOnFocus(): void
    {
        $html = $this->render('5.3.42.0', static function (FormBuilderInterface $builder): void {
            $builder->add('title', TextType::class);
        });

        self::assertStringContainsString('data-action="focus-&gt;contao--scroll-offset#store"', $html);
    }

    public function testFrontendThemeDoesNotToggleFieldsets(): void
    {
        $html = $this->render('5.7.0.0', static function (FormBuilderInterface $builder): void {
            $builder->add('details', FieldsetType::class, [
                'legend'     => 'Details',
                'toggleable' => true,
                'fields'     => static function (FormBuilderInterface $builder): void {
                    $builder->add('title', TextType::class);
                },
            ]);
        }, 'contao_frontend.html.twig');

        self::assertStringContainsString('<legend>Details</legend>', $html);
        self::assertStringNotContainsString('toggleFieldset', $html);
        self::assertStringNotContainsString('contao--toggle-fieldset', $html);
    }

    /** @param callable(FormBuilderInterface): void $build */
    private function render(string $contaoVersion, callable $build, string $theme = 'contao_backend.html.twig'): string
    {
        $scopeMatcher = $this->createStub(RequestScopeMatcher::class);
        $scopeMatcher->method('isBackendRequest')->willReturn(true);

        $icons = $this->createStub(Adapter::class);
        $icons->method('__call')->willReturnCallback(
            static fn (mixed ...$call): string => '[' . $call[1][0] . ']',
        );
        $framework = $this->createStub(ContaoFramework::class);
        $framework->method('getAdapter')->willReturn($icons);

        $formFactory = Forms::createFormFactoryBuilder()
            ->addTypeExtension(new WidgetClassExtension($scopeMatcher, new BackendFeatures($contaoVersion)))
            ->addTypeExtension(new ToggleableFieldsetExtension())
            ->addType(new FieldsetType())
            ->getFormFactory();

        $builder = $formFactory->createNamedBuilder('form', FormType::class);
        $build($builder);

        $twig = new Environment(
            new FilesystemLoader([
                dirname(__DIR__, 2) . '/vendor/symfony/twig-bridge/Resources/views/Form',
                dirname(__DIR__, 2) . '/src/Resources/views/form',
            ]),
            ['strict_variables' => true],
        );
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new FormExtension());
        $twig->addExtension(
            new TwigExtension(
                new CsrfTokenProvider($this->createStub(CsrfTokenManagerInterface::class), 'token'),
                $framework,
            ),
        );
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            FormRenderer::class => static fn () => new FormRenderer(
                new TwigRendererEngine([$theme], $twig),
            ),
        ]));

        return $twig->createTemplate('{{ form_widget(form) }}')->render(['form' => $builder->getForm()->createView()]);
    }
}
