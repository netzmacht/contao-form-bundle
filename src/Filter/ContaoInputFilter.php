<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Filter;

use Composer\InstalledVersions;
use Contao\Config;
use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\Input;

use function is_numeric;
use function version_compare;

/**
 * Filters the submitted data like Contao filters the input of a widget.
 *
 * Contao 5 encodes the input: special chars are encoded unless decodeEntities is set and tags are stripped unless
 * allowHtml is set. Contao 6 stores the raw input and only sanitizes the HTML of fields allowing HTML, the options
 * decodeEntities and useRawRequestData do not exist anymore.
 */
final class ContaoInputFilter
{
    /**
     * Contao input adapter.
     *
     * @var Adapter<Input>
     */
    private Adapter $inputAdapter;

    /**
     * Config adapter.
     *
     * @var Adapter<Config>
     */
    private Adapter $configAdapter;

    /**
     * Request scope matcher.
     */
    private ScopeMatcher $scopeMatcher;

    /**
     * Whether Contao encodes the user input (Contao 5).
     */
    private bool $inputEncoding;

    /**
     * @param Adapter<Input>  $inputAdapter  The input adapter.
     * @param Adapter<Config> $configAdapter The config adapter.
     * @param ScopeMatcher    $scopeMatcher  Scope matcher.
     * @param bool|null       $inputEncoding Whether Contao encodes the input, detected by the installed
     *                                       version if not given.
     */
    public function __construct(
        Adapter $inputAdapter,
        Adapter $configAdapter,
        ScopeMatcher $scopeMatcher,
        bool|null $inputEncoding = null,
    ) {
        $this->inputAdapter  = $inputAdapter;
        $this->scopeMatcher  = $scopeMatcher;
        $this->configAdapter = $configAdapter;
        $this->inputEncoding = $inputEncoding ?? self::detectInputEncoding();
    }

    /**
     * Contao encodes the input up to Contao 5. An unknown version or a branch without alias like "dev-main" is
     * considered as the latest version.
     *
     * The Contao mono repository (contao/contao) replaces contao/core-bundle, so composer knows no version of it. The
     * version of contao/contao is used then.
     */
    private static function detectInputEncoding(): bool
    {
        foreach (['contao/core-bundle', 'contao/contao'] as $package) {
            $version = InstalledVersions::isInstalled($package) ? InstalledVersions::getVersion($package) : null;

            if ($version !== null && $version !== '' && is_numeric($version[0])) {
                return version_compare($version, '6.0', '<');
            }
        }

        return false;
    }

    /**
     * Filter to get raw data. Contao 6 does not filter the raw data at all.
     *
     * @param mixed $data Given data.
     *
     * @return mixed
     */
    public function filterRaw($data)
    {
        if (! $this->inputEncoding) {
            return $data;
        }

        $data = $this->inputAdapter->__call('preserveBasicEntities', [$data]);
        $data = $this->inputAdapter->__call('xssClean', [$data, true]);

        if (! $this->scopeMatcher->isBackendRequest()) {
            return $this->inputAdapter->__call('encodeInsertTags', [$data]);
        }

        return $data;
    }

    /**
     * Filter the given data.
     *
     * With Contao 6 the data is only filtered if HTML is allowed: the tags which are not allowed are stripped and in
     * the frontend the insert tags are encoded. Otherwise the data is returned unchanged.
     *
     * @param mixed $data           The data.
     * @param bool  $decodeEntities If true entities will be encoded. Ignored by Contao 6.
     * @param bool  $allowHtml      Allow html.
     *
     * @return mixed
     */
    public function filter($data, bool $decodeEntities = false, bool $allowHtml = false)
    {
        if (! $this->inputEncoding) {
            return $allowHtml ? $this->sanitizeHtml($data) : $data;
        }

        $data = $this->inputAdapter->__call('decodeEntities', [$data]);
        $data = $this->inputAdapter->__call('xssClean', [$data, true]);
        $data = $this->inputAdapter->__call('stripTags', [$data, $this->getAllowedTags($allowHtml)]);

        if (! $decodeEntities) {
            $data = $this->inputAdapter->__call('encodeSpecialChars', [$data]);
        }

        if (! $this->scopeMatcher->isBackendRequest()) {
            return $this->inputAdapter->__call('encodeInsertTags', [$data]);
        }

        return $data;
    }

    /**
     * Sanitize the HTML like Contao 6 does for a field allowing HTML.
     *
     * @param mixed $data The data.
     *
     * @return mixed
     */
    private function sanitizeHtml($data)
    {
        $data = $this->inputAdapter->__call(
            'stripTags',
            [
                $data,
                (string) $this->configAdapter->__call('get', ['allowedTags']),
                (string) $this->configAdapter->__call('get', ['allowedAttributes']),
            ],
        );

        if (! $this->scopeMatcher->isBackendRequest()) {
            return $this->inputAdapter->__call('encodeInsertTags', [$data]);
        }

        return $data;
    }

    /**
     * Get all allowed tags as string.
     *
     * @param bool $allowHtml Allowed html.
     */
    private function getAllowedTags(bool $allowHtml): string
    {
        if ($allowHtml) {
            return (string) $this->configAdapter->__call('get', ['allowedTags']);
        }

        return '';
    }
}
