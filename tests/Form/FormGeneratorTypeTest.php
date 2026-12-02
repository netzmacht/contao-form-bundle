<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Contao\CoreBundle\Framework\Adapter;
use Contao\FormFieldModel;
use Contao\FormModel;
use Contao\Model\Collection;
use Netzmacht\Contao\Toolkit\Data\Model\Repository;
use Netzmacht\Contao\Toolkit\Data\Model\RepositoryManager;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\FieldsetFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\RadioFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\TextFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\UploadFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGeneratorType;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\ModelFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

use function serialize;

final class FormGeneratorTypeTest extends TestCase
{
    public function testMandatoryFieldRejectsEmptyValue(): void
    {
        $form = $this->createForm([['type' => 'text', 'name' => 'firstname', 'mandatory' => '1']]);

        $form->submit(['firstname' => '']);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('firstname')->getErrors());
    }

    public function testOptionalFieldAcceptsEmptyValue(): void
    {
        $form = $this->createForm([['type' => 'text', 'name' => 'firstname', 'mandatory' => '']]);

        $form->submit(['firstname' => '']);

        self::assertTrue($form->isValid());
    }

    public function testMandatoryChoiceRejectsMissingSelection(): void
    {
        $options = serialize([['value' => 'a', 'label' => 'A', 'default' => '', 'group' => '']]);
        $form    = $this->createForm(
            [['type' => 'radio', 'name' => 'choice', 'mandatory' => '1', 'options' => $options]],
        );

        $form->submit([]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('choice')->getErrors());
    }

    /**
     * @param list<array<string,mixed>> $fields
     * @param array<string,mixed>       $options
     */
    private function createForm(array $fields, array $options = []): FormInterface
    {
        $formModel   = ModelFactory::create(FormModel::class, ['id' => 1, 'method' => 'POST', 'attributes' => '']);
        $fieldModels = [];
        foreach ($fields as $index => $field) {
            $fieldModels[] = ModelFactory::create(FormFieldModel::class, ['id' => $index + 1, 'pid' => 1] + $field);
        }

        $formRepository = $this->createStub(Repository::class);
        $formRepository->method('find')->willReturn($formModel);
        $fieldRepository = $this->createStub(Repository::class);
        $fieldRepository->method('findBy')->willReturn(new Collection($fieldModels, 'tl_form_field'));

        $repositoryManager = $this->createStub(RepositoryManager::class);
        $repositoryManager->method('getRepository')->willReturnMap(
            [[FormModel::class, $formRepository], [FormFieldModel::class, $fieldRepository]],
        );

        $configAdapter = $this->createStub(Adapter::class);
        $configAdapter->method('__call')->willReturn(2048000);

        $builder = new FieldTypeBuilder(
            [
                new TextFieldMapper(),
                new RadioFieldMapper(),
                new UploadFieldMapper($configAdapter),
                new FieldsetFieldMapper(),
            ],
        );

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addExtension(new HttpFoundationExtension())
            ->addType(new FormGeneratorType($repositoryManager, $builder))
            ->getFormFactory()
            ->create(FormGeneratorType::class, null, ['formId' => 1] + $options);
    }
}
