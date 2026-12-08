<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Resources;

use Netzmacht\ContaoFormBundle\Form\FieldsetType;
use Netzmacht\ContaoFormBundle\Form\InputUnitType;
use Netzmacht\ContaoFormBundle\Form\KeyValueWizardType;
use Netzmacht\ContaoFormBundle\Form\ListWizardType;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\RendersForms;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

use function substr_count;

final class BackendThemeTest extends TestCase
{
    use RendersForms;

    public function testRendersHelpTextOfSymfonysHelpOption(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class, ['help' => 'Enter your name']);
            $builder->add('other', TextType::class);
        });

        self::assertSame(1, substr_count($html, '<p class="tl_help tl_tip"'));
        self::assertStringContainsString('<p class="tl_help tl_tip" id="form_name_help">Enter your name</p>', $html);
    }

    public function testRendersInputUnitLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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

    public function testRendersListWizardWithRowWizardController(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('list', ListWizardType::class);
        });

        self::assertSame(1, substr_count($html, '<li data-contao--row-wizard-target="row">'));
        self::assertStringContainsString('name="form[list][0]"', $html);
        self::assertStringNotContainsString('__name__', $html);
    }

    public function testRendersKeyValueWizardWithRowWizardController(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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

    public function testRefersToHelpAndErrorWithAriaAttributes(): void
    {
        $html = $this->render(
            static function (FormBuilderInterface $builder): void {
                $builder->add('name', TextType::class, ['help' => 'Your name', 'constraints' => [new NotBlank()]]);
            },
            'contao_backend.html.twig',
            ['name' => ''],
        );

        self::assertStringContainsString('<p class="tl_help tl_tip" id="form_name_help">', $html);
        self::assertStringContainsString('<ul class="tl_error" id="form_name_error">', $html);
        self::assertMatchesRegularExpression('/<input[^>]* aria-describedby="form_name_help form_name_error"/', $html);
        self::assertMatchesRegularExpression('/<input[^>]* aria-invalid="true"/', $html);
    }

    public function testValidFieldIsNotMarkedAsInvalid(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class);
        });

        self::assertStringNotContainsString('aria-invalid', $html);
        self::assertStringNotContainsString('aria-describedby', $html);
    }

    public function testRendersChoicesControllerForChosenSelect(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add(
                'member',
                ChoiceType::class,
                ['choices' => ['A' => 'a'], 'contaoWidget' => ['chosen' => true]],
            );
        });

        self::assertStringContainsString('<div class="tl_select_wrapper" data-controller="contao--choices">', $html);
        self::assertStringNotContainsString('tl_chosen', $html);
    }

    public function testRendersCheckAllController(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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

    public function testRendersColorPicker(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('color', TextType::class, ['contaoWidget' => ['color_picker' => true]]);
        });

        self::assertStringContainsString('class="widget wizard" data-controller="contao--color-picker"', $html);
        self::assertStringContainsString('data-contao--color-picker-target="input"', $html);
        self::assertStringContainsString('<div data-contao--color-picker-target="button"></div>', $html);
    }

    public function testRendersPickerLikeTheDcaPickerOfContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('url', TextType::class, ['label' => 'Target', 'contaoWidget' => ['picker' => true]]);
        });

        self::assertStringContainsString('class="widget wizard dcapicker"', $html);
        self::assertStringContainsString(
            '<input type="text" id="form_url" name="form[url]"',
            $html,
        );
        self::assertStringContainsString(
            '<a href="/contao/picker?context=link" class="picker-wizard" data-input="form_url" data-title="Target"',
            $html,
        );
        self::assertStringContainsString('Backend.openModalSelector(', $html);
        self::assertStringContainsString('[pickpage.svg]</a>', $html);
    }

    public function testRendersPickerOfAContextWithIcon(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('file', TextType::class, [
                'contaoWidget' => ['picker' => ['context' => 'file', 'extras' => ['icon' => 'pickfile.svg']]],
            ]);
        });

        self::assertStringContainsString('<a href="/contao/picker?context=file" class="picker-wizard"', $html);
        self::assertStringContainsString('[pickfile.svg]</a>', $html);
    }

    public function testOmitsPickerOfAnUnsupportedContext(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('url', TextType::class, ['contaoWidget' => ['picker' => ['context' => 'unknown']]]);
        });

        self::assertStringNotContainsString('picker-wizard', $html);
        self::assertStringNotContainsString('dcapicker', $html);
    }

    public function testMarksOnlyTheHeadlineOfARequiredExpandedChoiceAsMandatory(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('mode', ChoiceType::class, [
                'label'    => 'Mode',
                'choices'  => ['First' => 'a', 'Second' => 'b'],
                'expanded' => true,
                'required' => true,
            ]);
        });

        self::assertSame(1, substr_count($html, '<span class="mandatory">*</span>'));
        self::assertSame(1, substr_count($html, '<span class="invisible">'));
        self::assertSame(1, substr_count($html, 'class="required"'));
    }

    public function testMarksARequiredSingleCheckboxAsMandatory(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('confirm', CheckboxType::class, ['label' => 'Confirm', 'required' => true]);
        });

        self::assertSame(1, substr_count($html, '<span class="mandatory">*</span>'));
    }

    public function testRendersAutogrowTextarea(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('note', TextareaType::class);
        });

        self::assertStringContainsString('data-controller="contao--textarea-autogrow"', $html);
        self::assertStringNotContainsString('rows=', $html);
    }

    public function testRendersToggleFieldsetController(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('title', TextType::class);
        });

        self::assertStringContainsString('data-action="focus-&gt;contao--scroll-offset#store"', $html);
    }

    public function testFrontendThemeDoesNotToggleFieldsets(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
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

    /**
     * @param callable(FormBuilderInterface):void $build
     * @param array<string,mixed>|null            $submit
     */
    private function render(
        callable $build,
        string $theme = 'contao_backend.html.twig',
        array|null $submit = null,
    ): string {
        return $this->renderForm($theme, $build, $submit);
    }
}
