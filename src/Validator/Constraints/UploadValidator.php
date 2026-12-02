<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Validator\Constraints;

use Contao\StringUtil;
use Contao\Validator;
use enshrined\svgSanitize\Sanitizer;
use InvalidArgumentException;
use Override;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Contracts\Translation\TranslatorInterface;

use function file_get_contents;
use function getimagesize;
use function gzdecode;
use function gzencode;
use function in_array;
use function pathinfo;
use function str_starts_with;
use function strtolower;

use const PATHINFO_EXTENSION;

/**
 * Validates an uploaded file like the upload field of the Contao form generator (Contao\FormUpload).
 *
 * Like Contao, an SVG file is sanitized while it is validated, so the uploaded file is changed.
 *
 * @psalm-suppress PropertyNotSetInConstructor - $context is declared and initialized by the parent class
 */
final class UploadValidator extends ConstraintValidator
{
    /** @param TranslatorInterface $translator The translator. */
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (! $constraint instanceof Upload) {
            throw new UnexpectedTypeException($constraint, Upload::class);
        }

        if (! $value instanceof UploadedFile) {
            return;
        }

        $fileName = $this->sanitizeFileName($value->getClientOriginalName());
        if ($fileName === null) {
            $this->addViolation('filename');

            return;
        }

        if (! $this->validateImageSize($value, $fileName, $constraint)) {
            return;
        }

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['svg', 'svgz'], true) || $this->sanitizeSvg($value->getPathname())) {
            return;
        }

        $this->addViolation('fileerror', ['Invalid SVG', $fileName]);
    }

    /**
     * Sanitize the file name like Contao, null if the file name is invalid.
     *
     * @param string $fileName The original file name.
     */
    private function sanitizeFileName(string $fileName): string|null
    {
        try {
            $fileName = StringUtil::sanitizeFileName($fileName);
        } catch (InvalidArgumentException) {
            return null;
        }

        return Validator::isValidFileName($fileName) ? $fileName : null;
    }

    /**
     * Validate the maximum size of an image. Other files are always valid.
     *
     * @param UploadedFile $file     The uploaded file.
     * @param string       $fileName The sanitized file name.
     * @param Upload       $upload   The constraint.
     */
    private function validateImageSize(UploadedFile $file, string $fileName, Upload $upload): bool
    {
        $imageSize = @getimagesize($file->getPathname());
        if ($imageSize === false) {
            return true;
        }

        if ($upload->maxImageWidth > 0 && $imageSize[0] > $upload->maxImageWidth) {
            $this->addViolation('filewidth', [$fileName, $upload->maxImageWidth]);

            return false;
        }

        if ($upload->maxImageHeight > 0 && $imageSize[1] > $upload->maxImageHeight) {
            $this->addViolation('fileheight', [$fileName, $upload->maxImageHeight]);

            return false;
        }

        return true;
    }

    /**
     * Sanitize an SVG file like Contao (FileUpload::sanitizeSvg(), which is internal). Gzip compressed files are
     * supported.
     *
     * @param string $path The path of the file.
     */
    private function sanitizeSvg(string $path): bool
    {
        $data = @file_get_contents($path);
        if ($data === false || $data === '') {
            return false;
        }

        $gzip = str_starts_with($data, "\x1F\x8B");
        if ($gzip) {
            $data = @gzdecode($data);
            if ($data === false || $data === '') {
                return false;
            }
        }

        $data = (new Sanitizer())->sanitize($data);
        if ($data === false || $data === '') {
            return false;
        }

        (new Filesystem())->dumpFile($path, $gzip ? (string) gzencode($data) : $data);

        return true;
    }

    /**
     * Add a violation with a Contao error message.
     *
     * @param string           $key        The key of the error message in the language array ERR.
     * @param list<string|int> $parameters The parameters of the error message.
     */
    private function addViolation(string $key, array $parameters = []): void
    {
        $this->context
            ->buildViolation($this->translator->trans('ERR.' . $key, $parameters, 'contao_default'))
            ->addViolation();
    }
}
