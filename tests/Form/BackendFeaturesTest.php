<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Composer\InstalledVersions;
use Netzmacht\ContaoFormBundle\Form\BackendFeatures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function version_compare;

final class BackendFeaturesTest extends TestCase
{
    /** @return iterable<string, array{string|null, bool, bool, bool, bool}> */
    public static function versions(): iterable
    {
        yield 'Contao 5.3' => ['5.3.42.0', false, false, false, false];
        yield 'Contao 5.4' => ['5.4.14.0', false, false, false, false];
        yield 'Contao 5.5' => ['5.5.0.0', true, true, false, false];
        yield 'Contao 5.6' => ['5.6.11.0', true, true, false, false];
        yield 'Contao 5.7' => ['5.7.0.0', true, true, true, true];
        yield 'Contao 5.7 dev' => ['5.7.9999999.9999999-dev', true, true, true, true];
        yield 'branch alias' => ['dev-main', true, true, true, true];
        yield 'empty version' => ['', true, true, true, true];
        yield 'unknown version' => [null, true, true, true, true];
    }

    #[DataProvider('versions')]
    public function testFeaturesDependOnTheContaoVersion(
        string|null $version,
        bool $choices,
        bool $colorPicker,
        bool $checkAll,
        bool $autogrow,
    ): void {
        $features = new BackendFeatures($version);

        self::assertSame($choices, $features->choices());
        self::assertSame($colorPicker, $features->colorPicker());
        self::assertSame($checkAll, $features->checkAll());
        self::assertSame($autogrow, $features->textareaAutogrow());
    }

    /** @return iterable<string, array{string|null, bool}> */
    public static function rowWizardVersions(): iterable
    {
        yield 'Contao 5.3' => ['5.3.42.0', false];
        yield 'Contao 5.5' => ['5.5.0.0', false];
        yield 'Contao 5.6' => ['5.6.0.0', true];
        yield 'Contao 5.7' => ['5.7.0.0', true];
        yield 'unknown version' => [null, true];
    }

    #[DataProvider('rowWizardVersions')]
    public function testRowWizardControllerIsAvailableSinceContao56(string|null $version, bool $rowWizard): void
    {
        self::assertSame($rowWizard, (new BackendFeatures($version))->rowWizard());
    }

    /** @return iterable<string, array{string|null, bool}> */
    public static function inputEncodingVersions(): iterable
    {
        yield 'Contao 5.7' => ['5.7.17.0', true];
        yield 'Contao 6.0' => ['6.0.0.0', false];
        yield 'Contao 6.0 dev' => ['6.0.9999999.9999999-dev', false];
        yield 'unknown version' => [null, false];
    }

    #[DataProvider('inputEncodingVersions')]
    public function testInputIsEncodedBeforeContao6(string|null $version, bool $inputEncoding): void
    {
        self::assertSame($inputEncoding, (new BackendFeatures($version))->inputEncoding());
    }

    public function testReadsTheInstalledContaoVersion(): void
    {
        $version = (string) InstalledVersions::getVersion('contao/core-bundle');

        self::assertSame(
            version_compare($version, '5.7', '>='),
            BackendFeatures::fromInstalledVersions()->checkAll(),
        );
    }
}
