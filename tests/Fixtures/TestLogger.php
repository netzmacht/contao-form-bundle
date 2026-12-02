<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Fixtures;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/** Logger which records the log entries. */
final class TestLogger extends AbstractLogger
{
    /** @var list<array{string, string, array<array-key, mixed>}> */
    public array $logs = [];

    /** {@inheritDoc} */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->logs[] = [(string) $level, (string) $message, $context];
    }
}
