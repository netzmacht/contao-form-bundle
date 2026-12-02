<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\FormGenerator\Mapper;

use Contao\FormFieldModel;
use Netzmacht\ContaoFormBundle\Form\AltchaType;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\AltchaFieldMapper;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\ModelFactory;
use PHPUnit\Framework\TestCase;

final class AltchaFieldMapperTest extends TestCase
{
    public function testSupportsAltchaFields(): void
    {
        $mapper = new AltchaFieldMapper();

        self::assertTrue($mapper->supports($this->model([])));
        self::assertFalse($mapper->supports($this->model(['type' => 'captcha'])));
        self::assertSame(AltchaType::class, $mapper->getTypeClass($this->model([])));
    }

    public function testUsesNameOrFallback(): void
    {
        $mapper = new AltchaFieldMapper();

        self::assertSame('spam', $mapper->getName($this->model(['name' => 'spam'])));
        self::assertSame('altcha_3', $mapper->getName($this->model(['name' => ''])));
    }

    public function testMapsTheSettingsOfTheFormField(): void
    {
        $options = (new AltchaFieldMapper())->getOptions(
            $this->model(
                [
                    'label'            => 'Spam &amp; protection',
                    'class'            => 'my-class',
                    'altchaAuto'       => 'onfocus',
                    'altchaHideLogo'   => '1',
                    'altchaHideFooter' => '',
                    'altchaFloating'   => '1',
                ],
            ),
            new FieldTypeBuilder([]),
            static fn (): null => null,
        );

        self::assertSame(
            [
                'label'       => 'Spam & protection',
                'attr'        => ['class' => 'my-class'],
                'auto'        => 'onfocus',
                'hide_logo'   => true,
                'hide_footer' => false,
                'floating'    => true,
            ],
            $options,
        );
    }

    public function testWithoutAutoSetting(): void
    {
        $options = (new AltchaFieldMapper())->getOptions(
            $this->model(['altchaAuto' => '']),
            new FieldTypeBuilder([]),
            static fn (): null => null,
        );

        self::assertNull($options['auto']);
        self::assertSame([], $options['attr']);
    }

    /** @param array<string,mixed> $row */
    private function model(array $row): FormFieldModel
    {
        return ModelFactory::create(FormFieldModel::class, $row + ['id' => 3, 'type' => 'altcha', 'name' => 'altcha']);
    }
}
