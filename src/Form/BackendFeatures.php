<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Composer\InstalledVersions;

use function is_numeric;
use function version_compare;

/**
 * Tells which dynamic backend features of Contao are available in the installed version.
 *
 * Contao replaced its MooTools scripts by Stimulus controllers step by step. The backend form theme renders the
 * Stimulus markup only if the installed version ships the controller and falls back to the legacy behaviour otherwise:
 *
 *  - contao--toggle-fieldset and contao--scroll-offset: Contao 5.3
 *  - contao--choices (eval.chosen) and contao--color-picker (eval.colorpicker): Contao 5.5
 *  - contao--row-wizard (list and key value wizards): Contao 5.6
 *  - contao--check-all (select all of a checkbox list) and contao--textarea-autogrow: Contao 5.7
 *
 * It also tells whether the installed version encodes the user input, which Contao 6 does not anymore.
 *
 * If the version is unknown, e.g. a branch without alias, all features are enabled. Without the controller the markup
 * is just dead, apart from the "select all" checkbox which then does nothing.
 */
final readonly class BackendFeatures
{
    /** @param string|null $contaoVersion Installed version of contao/core-bundle, e.g. "5.7.1.0", null if unknown. */
    public function __construct(private string|null $contaoVersion)
    {
    }

    /**
     * Reads the installed version of contao/core-bundle.
     *
     * The Contao mono repository (contao/contao) replaces contao/core-bundle, so composer knows no version of it. The
     * version of contao/contao is used then.
     */
    public static function fromInstalledVersions(): self
    {
        foreach (['contao/core-bundle', 'contao/contao'] as $package) {
            $version = InstalledVersions::isInstalled($package) ? InstalledVersions::getVersion($package) : null;

            if ($version !== null) {
                return new self($version);
            }
        }

        return new self(null);
    }

    /** Whether select menus are enhanced by the contao--choices controller, otherwise by the legacy class tl_chosen. */
    public function choices(): bool
    {
        return $this->isAtLeast('5.5');
    }

    /** Whether the contao--color-picker controller is available. There is no fallback for older versions. */
    public function colorPicker(): bool
    {
        return $this->isAtLeast('5.5');
    }

    /**
     * Whether "select all" of a checkbox list uses the contao--check-all controller.
     *
     * Older versions use Backend.toggleCheckboxGroup().
     */
    public function checkAll(): bool
    {
        return $this->isAtLeast('5.7');
    }

    /** Whether the contao--textarea-autogrow controller is available. Older versions keep the given rows. */
    public function textareaAutogrow(): bool
    {
        return $this->isAtLeast('5.7');
    }

    /** Whether the contao--row-wizard controller of the list and key value wizards is available. */
    public function rowWizard(): bool
    {
        return $this->isAtLeast('5.6');
    }

    /**
     * Whether Contao encodes the user input. Contao 6 stores the raw input and only sanitizes fields allowing HTML.
     */
    public function inputEncoding(): bool
    {
        return ! $this->isAtLeast('6.0');
    }

    private function isAtLeast(string $version): bool
    {
        // An unknown version or a branch without alias like "dev-main" is considered as the latest version.
        if ($this->contaoVersion === null || $this->contaoVersion === '' || ! is_numeric($this->contaoVersion[0])) {
            return true;
        }

        return version_compare($this->contaoVersion, $version, '>=');
    }
}
