<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\FormFieldModel;
use Contao\FormModel;
use Contao\Model\Collection;
use Netzmacht\Contao\Toolkit\Data\Model\Repository;
use Netzmacht\Contao\Toolkit\Data\Model\RepositoryManager;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\FieldsetFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\HiddenFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\RadioFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\RangeFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\TextFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\UploadFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGeneratorType;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\ModelFactory;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\UsesContaoContainer;
use Netzmacht\ContaoFormBundle\Validator\Constraints\UploadValidator;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Form\Extension\Core\Type\RangeType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;
use Symfony\Contracts\Translation\TranslatorInterface;

use function file_get_contents;
use function file_put_contents;
use function gzdecode;
use function gzencode;
use function implode;
use function pack;
use function restore_error_handler;
use function serialize;
use function set_error_handler;
use function str_repeat;
use function strtr;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const E_USER_DEPRECATED;

final class FormGeneratorTypeTest extends TestCase
{
    use UsesContaoContainer;

    /** @var list<string> */
    private array $tempFiles = [];

    #[Override]
    protected function setUp(): void
    {
        $this->setUpContaoContainer();
    }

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

    public function testInsertTagsOfDefaultValueAreReplaced(): void
    {
        $form = $this->createForm(
            [
                ['type' => 'text', 'name' => 'email', 'value' => '{{user::email}}'],
                ['type' => 'hidden', 'name' => 'origin', 'value' => 'page {{page::id}}'],
            ],
        );

        self::assertSame('[user::email]', $form->get('email')->getData());
        self::assertSame('page [page::id]', $form->get('origin')->getData());
    }

    public function testInsertTagsOfDefaultValueInsideFieldsetAreReplaced(): void
    {
        $form = $this->createForm(
            [
                ['type' => 'fieldsetStart'],
                ['type' => 'text', 'name' => 'email', 'value' => '{{user::email}}'],
                ['type' => 'fieldsetStop'],
            ],
        );

        self::assertSame('[user::email]', $form->get('fieldset_1')->get('email')->getData());
    }

    public function testRangeFieldIsMappedToRangeType(): void
    {
        $form = $this->createForm(
            [['type' => 'range', 'name' => 'amount', 'minval' => 1, 'maxval' => 10, 'step' => 2, 'value' => '5']],
        );

        $config = $form->get('amount')->getConfig();
        self::assertInstanceOf(RangeType::class, $config->getType()->getInnerType());
        self::assertSame(['min' => 1, 'max' => 10, 'step' => 2], $config->getOption('attr'));
        self::assertSame('5', $form->get('amount')->getData());
    }

    public function testRangeFieldWithoutStepHasNoStepAttribute(): void
    {
        $form = $this->createForm(
            [['type' => 'range', 'name' => 'amount', 'minval' => 1, 'maxval' => 10, 'step' => 0]],
        );

        self::assertSame(['min' => 1, 'max' => 10], $form->get('amount')->getConfig()->getOption('attr'));
    }

    public function testRangeFieldRejectsValueOutOfRange(): void
    {
        $form = $this->createForm([['type' => 'range', 'name' => 'amount', 'minval' => 1, 'maxval' => 10]]);

        $form->submit(['amount' => '11']);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('amount')->getErrors());
    }

    public function testRangeFieldAcceptsValueInRange(): void
    {
        $form = $this->createForm([['type' => 'range', 'name' => 'amount', 'minval' => 1, 'maxval' => 10]]);

        $form->submit(['amount' => '10']);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
    }

    public function testRangeFieldRejectsNonNumericValue(): void
    {
        $form = $this->createForm([['type' => 'range', 'name' => 'amount', 'minval' => 1, 'maxval' => 10]]);

        $form->submit(['amount' => 'abc']);

        self::assertFalse($form->isValid());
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

    public function testUploadAcceptsMultipleFiles(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf', 'multipleFiles' => '1']],
        );

        $form->submit(
            ['file' => [$this->createUpload('a.pdf', "%PDF-1.4\n"), $this->createUpload('b.pdf', "%PDF-1.4\n")]],
        );

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertCount(2, $form->get('file')->getData());
    }

    public function testUploadValidatesEveryFileOfMultipleFiles(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf', 'multipleFiles' => '1']],
        );

        $form->submit(['file' => [$this->createUpload('a.pdf', "%PDF-1.4\n"), $this->createUpload('b.php', '<?php')]]);

        self::assertFalse($form->isValid());
    }

    public function testMandatoryUploadOfMultipleFilesRejectsNoFile(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf', 'multipleFiles' => '1', 'mandatory' => '1']],
        );

        $form->submit(['file' => []]);

        self::assertFalse($form->isValid());
    }

    public function testUploadRejectsInvalidFileName(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'pdf']]);

        $form->submit(['file' => $this->createUpload(str_repeat('a', 252) . '.pdf', "%PDF-1.4\n%%EOF\n")]);

        self::assertSame(['ERR.filename'], $this->errorMessages($form, 'file'));
    }

    public function testUploadRejectsImageExceedingMaximumWidth(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'png', 'maxImageWidth' => 100]],
        );

        $form->submit(['file' => $this->createUpload('image.png', $this->png(101, 50))]);

        self::assertSame(['ERR.filewidth(image.png,100)'], $this->errorMessages($form, 'file'));
    }

    public function testUploadRejectsImageExceedingMaximumHeight(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'png', 'maxImageHeight' => 100]],
        );

        $form->submit(['file' => $this->createUpload('image.png', $this->png(50, 101))]);

        self::assertSame(['ERR.fileheight(image.png,100)'], $this->errorMessages($form, 'file'));
    }

    public function testUploadUsesMaximumImageSizeOfTheConfigByDefault(): void
    {
        $form = $this->createForm(
            [['type' => 'upload', 'name' => 'file', 'extensions' => 'png']],
            [],
            ['imageWidth' => 100],
        );

        $form->submit(['file' => $this->createUpload('image.png', $this->png(101, 50))]);

        self::assertSame(['ERR.filewidth(image.png,100)'], $this->errorMessages($form, 'file'));
    }

    public function testUploadAcceptsImageWithinMaximumSize(): void
    {
        $form = $this->createForm(
            [
                [
                    'type'           => 'upload',
                    'name'           => 'file',
                    'extensions'     => 'png',
                    'maxImageWidth'  => 100,
                    'maxImageHeight' => 100,
                ],
            ],
        );

        $form->submit(['file' => $this->createUpload('image.png', $this->png(100, 100))]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
    }

    public function testUploadSanitizesSvg(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'svg']]);
        $file = $this->createUpload(
            'image.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="1" height="1"/></svg>',
        );

        $form->submit(['file' => $file]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertStringNotContainsString('script', (string) file_get_contents($file->getPathname()));
        self::assertStringContainsString('<rect', (string) file_get_contents($file->getPathname()));
    }

    public function testUploadSanitizesCompressedSvg(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'svgz']]);
        $file = $this->createUpload(
            'image.svgz',
            (string) gzencode('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect/></svg>'),
        );

        $form->submit(['file' => $file]);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        $content = (string) gzdecode((string) file_get_contents($file->getPathname()));
        self::assertStringNotContainsString('script', $content);
    }

    public function testUploadRejectsInvalidSvg(): void
    {
        $form = $this->createForm([['type' => 'upload', 'name' => 'file', 'extensions' => 'svg']]);

        $form->submit(['file' => $this->createUpload('image.svg', 'no svg')]);

        self::assertSame(['ERR.fileerror(Invalid SVG,image.svg)'], $this->errorMessages($form, 'file'));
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
     * @param array<string,mixed>       $config  Values of the Contao config.
     */
    private function createForm(array $fields, array $options = [], array $config = []): FormInterface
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
        $config       += ['maxFileSize' => 2048000, 'imageWidth' => 0, 'imageHeight' => 0];
        $configAdapter->method('__call')->willReturnCallback(
            static fn (mixed ...$call): mixed => $config[$call[1][0]] ?? null,
        );

        $insertTagParser = $this->createStub(InsertTagParser::class);
        $insertTagParser->method('replaceInline')->willReturnCallback(
            static fn (string $value): string => strtr($value, ['{{' => '[', '}}' => ']']),
        );

        $builder = new FieldTypeBuilder(
            [
                new TextFieldMapper(),
                new RadioFieldMapper(),
                new RangeFieldMapper(),
                new UploadFieldMapper($configAdapter),
                new FieldsetFieldMapper(),
                new HiddenFieldMapper(),
            ],
            $insertTagParser,
        );

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = []): string => $parameters === []
                ? $id
                : $id . '(' . implode(',', $parameters) . ')',
        );
        $validator = Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory(
                new ConstraintValidatorFactory([UploadValidator::class => new UploadValidator($translator)]),
            )
            ->getValidator();

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension($validator))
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

    /** @return list<string> */
    private function errorMessages(FormInterface $form, string $field): array
    {
        $messages = [];
        foreach ($form->get($field)->getErrors() as $error) {
            self::assertInstanceOf(FormError::class, $error);
            $messages[] = $error->getMessage();
        }

        return $messages;
    }

    /** Creates the header of a PNG image, which is enough to determine its size. */
    private function png(int $width, int $height): string
    {
        return "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', $width, $height) . "\x08\x02\x00\x00\x00"
            . pack('N', 0);
    }
}
