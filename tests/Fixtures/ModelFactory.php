<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Contao\Model;
use ReflectionClass;

/** Creates Contao models with the given row without a database connection or a booted framework. */
final class ModelFactory
{
    /**
     * @param class-string<T>     $modelClass
     * @param array<string,mixed> $row
     *
     * @return T
     *
     * @template T of Model
     */
    public static function create(string $modelClass, array $row): Model
    {
        $reflection = new ReflectionClass($modelClass);
        $model      = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('arrData')->setValue($model, $row);

        return $model;
    }
}
