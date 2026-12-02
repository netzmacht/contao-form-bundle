<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Netzmacht\ContaoFormBundle\Form\FieldsetType;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;

final class FieldsetTypeTest extends TestCase
{
    public function testPassesOptionsToTheFields(): void
    {
        $form = $this->createForm(['name' => 'name', 'type' => TextType::class, 'options' => ['label' => 'Name']]);

        self::assertSame('Name', $form->get('fieldset')->get('name')->getConfig()->getOption('label'));
    }

    public function testFieldWithoutOptionsUsesDefaults(): void
    {
        $form = $this->createForm(['name' => 'name', 'type' => TextType::class]);

        self::assertNull($form->get('fieldset')->get('name')->getConfig()->getOption('label'));
    }

    #[IgnoreDeprecations]
    public function testDeprecatedAttrKeyIsStillSupported(): void
    {
        $this->expectUserDeprecationMessage(
            'Since netzmacht/contao-form-bundle 2.1: Passing the options of the field "name" of a fieldset as "attr" '
            . 'is deprecated, use "options" instead.',
        );

        $form = $this->createForm(['name' => 'name', 'type' => TextType::class, 'attr' => ['label' => 'Name']]);

        self::assertSame('Name', $form->get('fieldset')->get('name')->getConfig()->getOption('label'));
    }

    /** @param array<string,mixed> $field */
    private function createForm(array $field): FormInterface
    {
        return Forms::createFormFactory()
            ->createBuilder(FormType::class)
            ->add('fieldset', FieldsetType::class, ['fields' => [$field]])
            ->getForm();
    }
}
