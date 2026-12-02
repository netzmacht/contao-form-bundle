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
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

use function file_put_contents;
use function restore_error_handler;
use function serialize;
use function set_error_handler;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const E_USER_DEPRECATED;

final class FormGeneratorTypeTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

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

    public function testUploadFieldAcceptsAllowedExtension(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf,txt']]);

        $form->submit(['file' => $this->createUpload('document.pdf', "%PDF-1.4\n%%EOF\n")]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
    }

    public function testUploadFieldRejectsOtherExtensions(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf,txt']]);

        $form->submit(['file' => $this->createUpload('script.php', '<?php echo 1;')]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('file')->getErrors());
    }

    public function testUnsupportedFieldsAreIgnoredByDefault(): void
    {
        $form = $this->createForm([['type' => 'unknown', 'name' => 'foo'], ['type' => 'text', 'name' => 'bar']]);

        self::assertFalse($form->has('foo'));
        self::assertTrue($form->has('bar'));
    }

    public function testUnsupportedFieldThrowsIfNotIgnored(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unsupported form field type "unknown" of form field ID 1');

        $this->createForm([['type' => 'unknown', 'name' => 'foo']], ['ignoreUnsupported' => false]);
    }

    public function testFieldsetsAreSupportedIfUnsupportedFieldsAreNotIgnored(): void
    {
        $form = $this->createForm(
            [['type' => 'fieldsetStart'], ['type' => 'text', 'name' => 'bar'], ['type' => 'fieldsetStop']],
            ['ignoreUnsupported' => false],
        );

        self::assertTrue($form->get('fieldset_1')->has('bar'));
    }

    public function testFieldsetPassesFieldOptionsWithoutDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(
            static function (mixed ...$error) use (&$deprecations): bool {
                $deprecations[] = $error[1];

                return true;
            },
            E_USER_DEPRECATED,
        );

        try {
            $form = $this->createForm(
                [
                    ['type' => 'fieldsetStart'],
                    ['type' => 'text', 'name' => 'bar', 'label' => 'Bar'],
                    ['type' => 'fieldsetStop'],
                ],
            );
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame('Bar', $form->get('fieldset_1')->get('bar')->getConfig()->getOption('label'));
    }

    public function testUnsupportedFieldInsideFieldsetThrowsIfNotIgnored(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unsupported form field type "unknown" of form field ID 2');

        $this->createForm(
            [['type' => 'fieldsetStart'], ['type' => 'unknown', 'name' => 'foo'], ['type' => 'fieldsetStop']],
            ['ignoreUnsupported' => false],
        );
    }

    public function testIgnoredFieldTypesDoNotThrow(): void
    {
        $form = $this->createForm(
            [['type' => 'unknown', 'name' => 'foo']],
            ['ignoreUnsupported' => false, 'ignore' => ['unknown']],
        );

        self::assertFalse($form->has('foo'));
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

    private function createUpload(string $clientName, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $clientName, null, null, true);
    }
}
