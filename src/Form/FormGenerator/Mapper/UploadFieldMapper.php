<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\FormGenerator\Mapper;

use Assert\AssertionFailedException;
use Contao\CoreBundle\Framework\Adapter;
use Contao\FormFieldModel;
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FieldTypeBuilder;
use Netzmacht\ContaoFormBundle\Validator\Constraints\Upload;
use Override;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

use function explode;
use function min;
use function strtolower;
use function trim;

/**
 * Class UploadFieldMapper maps the upload form field to the FileType
 */
final class UploadFieldMapper extends AbstractFieldMapper
{
    /**
     * The form field type.
     */
    protected string $fieldType = 'upload';

    /**
     * The type class.
     */
    protected string $typeClass = FileType::class;

    /**
     * Config adapter.
     */
    private Adapter $configAdapter;

    /**
     * Construct.
     *
     * @param Adapter $configAdapter Config adapter.
     *
     * @throws AssertionFailedException When mapper is misconfigured.
     */
    public function __construct($configAdapter)
    {
        parent::__construct();

        $this->options['minlength'] = false;
        $this->options['maxlength'] = false;
        $this->options['value']     = false;

        $this->configAdapter = $configAdapter;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getOptions(FormFieldModel $model, FieldTypeBuilder $fieldTypeBuilder, callable $next): array
    {
        $options     = parent::getOptions($model, $fieldTypeBuilder, $next);
        $constraints = [
            new File(
                maxSize: $this->getMaxSize($model),
                extensions: $this->getAllowedExtensions((string) $model->extensions),
            ),
            new Upload(
                maxImageWidth: (int) ($model->maxImageWidth ?: $this->configAdapter->__call('get', ['imageWidth'])),
                maxImageHeight: (int) ($model->maxImageHeight ?: $this->configAdapter->__call('get', ['imageHeight'])),
            ),
        ];

        // Multiple files are supported since Contao 5.7, every file is validated
        $options['multiple'] = (bool) $model->multipleFiles;
        if ($options['multiple']) {
            $constraints = [new All($constraints)];
        }

        foreach ($constraints as $constraint) {
            $options['constraints'][] = $constraint;
        }

        return $options;
    }

    /**
     * Get the maximum file size in bytes, null if there is no limit.
     *
     * @param FormFieldModel $model The form field model.
     *
     * @return positive-int|null
     */
    private function getMaxSize(FormFieldModel $model): int|null
    {
        $maxSize = (int) $model->maxlength;
        if ($maxSize <= 0) {
            $maxSize = (int) min(
                UploadedFile::getMaxFilesize(),
                (int) $this->configAdapter->__call('get', ['maxFileSize']),
            );
        }

        return $maxSize > 0 ? $maxSize : null;
    }

    /**
     * Get the allowed file extensions.
     *
     * Like the upload field of Contao only the file extension is checked, not the mime type of the file. An extension
     * mapped to an empty list of mime types skips the mime type check of the file constraint.
     *
     * @param string $extensions Allowed file extensions as csv value.
     *
     * @return array<string,list<string>>
     */
    private function getAllowedExtensions(string $extensions): array
    {
        $allowed = [];

        foreach (explode(',', strtolower($extensions)) as $extension) {
            $extension = trim($extension);
            if ($extension === '') {
                continue;
            }

            $allowed[$extension] = [];
        }

        return $allowed;
    }
}
