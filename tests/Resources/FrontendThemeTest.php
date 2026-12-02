<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Resources;

use Netzmacht\ContaoFormBundle\Tests\Fixtures\RendersForms;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

use function preg_match;
use function strpos;
use function substr_count;

/** The frontend form theme renders the fields like the form fields of Contao 5. */
final class FrontendThemeTest extends TestCase
{
    use RendersForms;

    public function testRendersTextFieldLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class, ['label' => 'Name', 'required' => false]);
        });

        self::assertStringContainsString('<div class="widget widget-text">', $html);
        self::assertStringContainsString('<label for="form_name">Name</label>', $html);
        self::assertMatchesRegularExpression(
            '/<input type="text" id="form_name" name="form\[name]" class="text"/',
            $html,
        );
        self::assertStringNotContainsString('<h3>', $html);
    }

    public function testRendersMandatoryFieldLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class, ['label' => 'Name']);
        });

        self::assertStringContainsString('<div class="widget widget-text mandatory">', $html);
        self::assertStringContainsString(
            '<label for="form_name" class="mandatory"><span class="invisible">MSC.mandatory </span>Name'
            . '<span class="mandatory">*</span></label>',
            $html,
        );
    }

    public function testRendersErrorBeforeTheFieldWithAriaAttributes(): void
    {
        $html = $this->render(
            static function (FormBuilderInterface $builder): void {
                $builder->add('name', TextType::class, ['constraints' => [new NotBlank()]]);
            },
            ['name' => ''],
        );

        self::assertStringContainsString('<div class="widget widget-text mandatory error">', $html);
        self::assertStringContainsString('<p class="error" id="form_name_error">', $html);
        self::assertLessThan(strpos($html, '<input'), strpos($html, '<p class="error"'));
        self::assertMatchesRegularExpression('/<input[^>]* aria-invalid="true"/', $html);
        self::assertMatchesRegularExpression('/<input[^>]* aria-describedby="form_name_error"/', $html);
    }

    public function testRendersHelpAfterTheFieldWithAriaAttribute(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('name', TextType::class, ['help' => 'Your name']);
        });

        self::assertStringContainsString('<p class="help" id="form_name_help">Your name</p>', $html);
        self::assertLessThan(strpos($html, '<p class="help"'), strpos($html, '<input'));
        self::assertMatchesRegularExpression('/<input[^>]* aria-describedby="form_name_help"/', $html);
        self::assertStringNotContainsString('aria-invalid', $html);
    }

    public function testRendersTextareaLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('text', TextareaType::class, ['required' => false]);
        });

        self::assertStringContainsString('<div class="widget widget-textarea">', $html);
        self::assertMatchesRegularExpression('/<textarea[^>]* class="textarea"/', $html);
    }

    public function testRendersSelectLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('choice', ChoiceType::class, ['choices' => ['A' => 'a'], 'required' => false]);
        });

        self::assertStringContainsString('<div class="widget widget-select">', $html);
        self::assertMatchesRegularExpression('/<select[^>]* class="select"/', $html);
    }

    public function testRendersCheckboxListLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add(
                'choice',
                ChoiceType::class,
                ['label' => 'Options', 'choices' => ['A' => 'a'], 'multiple' => true, 'expanded' => true],
            );
        });

        self::assertStringContainsString('<div class="widget widget-checkbox mandatory">', $html);
        self::assertStringContainsString('<fieldset id="form_choice" class="checkbox_container">', $html);
        self::assertMatchesRegularExpression('/<legend>.*Options.*<\/legend>/s', $html);
        self::assertMatchesRegularExpression('/<input type="checkbox"[^>]* class="checkbox"/', $html);
        self::assertStringNotContainsString('<label for="form_choice"', $html);
    }

    public function testRendersRadioListLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('choice', ChoiceType::class, ['choices' => ['A' => 'a'], 'expanded' => true]);
        });

        self::assertStringContainsString('<div class="widget widget-radio mandatory">', $html);
        self::assertStringContainsString('<fieldset id="form_choice" class="radio_container">', $html);
        self::assertMatchesRegularExpression('/<input type="radio"[^>]* class="radio"/', $html);
        // Only the legend is marked as mandatory, not the options
        self::assertSame(1, substr_count($html, '<span class="mandatory">*</span>'));
        self::assertMatchesRegularExpression('/<legend>.*<span class="mandatory">\*<\/span><\/legend>/s', $html);
    }

    public function testRendersSingleCheckboxWithLabelAfterTheInput(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('agree', CheckboxType::class, ['label' => 'I agree']);
        });

        self::assertStringContainsString('<div class="widget widget-checkbox mandatory">', $html);
        self::assertMatchesRegularExpression(
            '/<input type="checkbox"[^>]* class="checkbox mandatory"[^>]*\/>'
            . '<label for="form_agree" class="mandatory"><span class="invisible">MSC.mandatory <\/span>I agree/',
            $html,
        );
    }

    public function testRendersUploadAndRangeLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('file', FileType::class, ['required' => false]);
            $builder->add('amount', RangeType::class, ['required' => false]);
        });

        self::assertStringContainsString('<div class="widget widget-upload">', $html);
        self::assertMatchesRegularExpression('/<input type="file"[^>]* class="upload"/', $html);
        self::assertStringContainsString('<div class="widget widget-range">', $html);
        self::assertMatchesRegularExpression('/<input type="range"[^>]* class="range"/', $html);
    }

    public function testRendersSubmitButtonLikeContao(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add('submit', SubmitType::class, ['label' => 'Send']);
        });

        self::assertStringContainsString('<div class="widget widget-submit">', $html);
        self::assertSame(1, preg_match('/<button type="submit"[^>]* class="submit"[^>]*>Send<\/button>/', $html));
    }

    public function testKeepsTheClassesOfTheWidgetAndTheField(): void
    {
        $html = $this->render(static function (FormBuilderInterface $builder): void {
            $builder->add(
                'name',
                TextType::class,
                ['required' => false, 'attr' => ['class' => 'field'], 'contaoWidget' => ['fe_class' => 'wide']],
            );
        });

        self::assertStringContainsString('<div class="widget widget-text wide">', $html);
        self::assertMatchesRegularExpression('/<input[^>]* class="text field"/', $html);
    }

    /**
     * @param callable(FormBuilderInterface):void $build
     * @param array<string,mixed>|null            $submit
     */
    private function render(callable $build, array|null $submit = null): string
    {
        return $this->renderForm('contao_frontend.html.twig', $build, $submit);
    }
}
