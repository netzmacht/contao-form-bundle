<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form\FormGenerator;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\FilesModel;
use Contao\FormFieldModel;
use Contao\FrontendUser;
use Contao\Model\Collection;
use Netzmacht\Contao\Toolkit\Data\Model\ContaoRepository;
use Netzmacht\Contao\Toolkit\Data\Model\RepositoryManager;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper\UploadFieldMapper;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\UploadHandler;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\ModelFactory;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\TestLogger;
use Netzmacht\ContaoFormBundle\Tests\Fixtures\UsesContaoContainer;
use Override;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function file_put_contents;
use function is_file;
use function mkdir;
use function sys_get_temp_dir;
use function tempnam;
use function uniqid;

final class UploadHandlerTest extends TestCase
{
    use UsesContaoContainer;

    private string $projectDir = '';

    #[Override]
    protected function setUp(): void
    {
        $this->setUpContaoContainer();

        $this->projectDir = sys_get_temp_dir() . '/' . uniqid('upload-handler-', true);
        mkdir($this->projectDir . '/files/uploads', 0777, true);
    }

    #[Override]
    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->projectDir);
    }

    public function testStoresFileInUploadFolder(): void
    {
        $result = $this->createHandler()->handleFormField($this->fieldModel(), $this->createUpload('document.pdf'));

        self::assertSame(['path' => 'files/uploads/document.pdf', 'model' => null], $result);
        self::assertTrue(is_file($this->projectDir . '/files/uploads/document.pdf'));
    }

    public function testDoesNotStoreFileIfDisabled(): void
    {
        $result = $this->createHandler()->handleFormField(
            $this->fieldModel(['storeFile' => '']),
            $this->createUpload('document.pdf'),
        );

        self::assertNull($result);
    }

    public function testDoesNotOverwriteExistingFiles(): void
    {
        $handler = $this->createHandler();
        $field   = $this->fieldModel(['doNotOverwrite' => '1']);

        $paths = [];
        for ($index = 0; $index < 3; $index++) {
            $paths[] = $handler->handleFormField($field, $this->createUpload('document.pdf'))['path'] ?? null;
        }

        self::assertSame(
            ['files/uploads/document.pdf', 'files/uploads/document__2.pdf', 'files/uploads/document__3.pdf'],
            $paths,
        );
    }

    public function testHandlesMultipleFilesOfAFormField(): void
    {
        $data = $this->createHandler($this->fieldModel(['multipleFiles' => '1']))->handleForm(
            1,
            ['file' => [$this->createUpload('a.pdf'), $this->createUpload('b.pdf')], 'other' => 'value'],
        );

        self::assertSame(
            [
                'file'  => [
                    ['path' => 'files/uploads/a.pdf', 'model' => null],
                    ['path' => 'files/uploads/b.pdf', 'model' => null],
                ],
                'other' => 'value',
            ],
            $data,
        );
    }

    public function testHandlesSingleFileOfAFormField(): void
    {
        $data = $this->createHandler($this->fieldModel())->handleForm(1, ['file' => $this->createUpload('a.pdf')]);

        self::assertSame(['file' => ['path' => 'files/uploads/a.pdf', 'model' => null]], $data);
    }

    public function testSynchronizesStoredFileWithTheDbafs(): void
    {
        $model = ModelFactory::create(FilesModel::class, ['path' => 'files/uploads/document.pdf']);
        $calls = [];
        $dbafs = static function (string $method, array $arguments) use ($model, &$calls): mixed {
            $calls[] = [$method, $arguments];

            return match ($method) {
                'shouldBeSynchronized' => $arguments === ['files/uploads/document.pdf'],
                'addResource' => $model,
                default => null,
            };
        };

        $result = $this->createHandler(null, new TestLogger(), $dbafs)
            ->handleFormField($this->fieldModel(), $this->createUpload('document.pdf'));

        self::assertSame(['path' => 'files/uploads/document.pdf', 'model' => $model], $result);
        self::assertSame(
            [
                ['shouldBeSynchronized', ['files/uploads/document.pdf']],
                ['addResource', ['files/uploads/document.pdf']],
                ['updateFolderHashes', ['files/uploads']],
            ],
            $calls,
        );
    }

    public function testStoresFileInHomeDirectoryOfTheFrontendUser(): void
    {
        mkdir($this->projectDir . '/files/home');

        $result = $this->createHandler(user: $this->frontendUser(['assignDir' => '1', 'homeDir' => 'home']))
            ->handleFormField($this->fieldModel(['useHomeDir' => '1']), $this->createUpload('document.pdf'));

        self::assertSame(['path' => 'files/home/document.pdf', 'model' => null], $result);
    }

    public function testStoresFileInUploadFolderIfFrontendUserHasNoHomeDirectory(): void
    {
        $result = $this->createHandler(user: $this->frontendUser(['assignDir' => '1', 'homeDir' => null]))
            ->handleFormField($this->fieldModel(['useHomeDir' => '1']), $this->createUpload('document.pdf'));

        self::assertSame(['path' => 'files/uploads/document.pdf', 'model' => null], $result);
    }

    public function testLogsUploadToContaoFilesChannel(): void
    {
        $logger = new TestLogger();
        $this->createHandler(null, $logger)->handleFormField($this->fieldModel(), $this->createUpload('document.pdf'));

        self::assertSame([['info', 'File "files/uploads/document.pdf" has been uploaded', []]], $logger->logs);
    }

    /** @param array<string,mixed> $row */
    private function fieldModel(array $row = []): FormFieldModel
    {
        return ModelFactory::create(
            FormFieldModel::class,
            $row + ['id' => 1, 'type' => 'upload', 'name' => 'file', 'storeFile' => '1', 'uploadFolder' => 'uuid'],
        );
    }

    private function createHandler(
        FormFieldModel|null $formField = null,
        TestLogger $logger = new TestLogger(),
        callable|null $dbafs = null,
        FrontendUser|null $user = null,
    ): UploadHandler {
        $filesRepository = $this->createStub(ContaoRepository::class);
        $filesRepository->method('findBy')->willReturn(
            $formField === null ? null : new Collection([$formField], 'tl_form_field'),
        );
        $filesRepository->method('__call')->willReturnCallback(
            static fn (string $method, array $arguments): FilesModel|null => match ([$method, $arguments]) {
                ['findByUuid', ['uuid']] => ModelFactory::create(FilesModel::class, ['path' => 'files/uploads']),
                ['findByUuid', ['home']] => ModelFactory::create(FilesModel::class, ['path' => 'files/home']),
                default => null,
            },
        );

        $repositoryManager = $this->createStub(RepositoryManager::class);
        $repositoryManager->method('getRepository')->willReturn($filesRepository);

        $dbafsAdapter = $this->createStub(Adapter::class);
        $dbafsAdapter->method('__call')->willReturnCallback($dbafs ?? static fn (): bool => false);

        $framework = $this->createStub(ContaoFramework::class);
        $framework->method('getAdapter')->willReturn($dbafsAdapter);
        $framework->method('createInstance')->willReturn($user);

        $tokenChecker = $this->createStub(TokenChecker::class);
        $tokenChecker->method('hasFrontendUser')->willReturn($user !== null);

        return new UploadHandler(
            $repositoryManager,
            new UploadFieldMapper($this->createStub(Adapter::class)),
            new Filesystem(),
            $framework,
            $logger,
            $this->projectDir,
            $tokenChecker,
        );
    }

    private function createUpload(string $clientName): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, "%PDF-1.4\n%%EOF\n");

        return new UploadedFile($path, $clientName, null, null, true);
    }

    /** @param array<string,mixed> $data */
    private function frontendUser(array $data): FrontendUser
    {
        $reflection = new ReflectionClass(FrontendUser::class);
        $user       = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('arrData')->setValue($user, $data);

        return $user;
    }
}
