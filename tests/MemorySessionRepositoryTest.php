<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use EugeneErg\Sessions\SessionRepository;
use EugeneErg\Sessions\Testing\MemorySessionRepository;
use EugeneErg\Sessions\Testing\SessionRepositoryPromises;
use Override;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\TestCase;

/** @internal */
#[CoversNamespace('EugeneErg\Sessions')]
final class MemorySessionRepositoryTest extends TestCase
{
    use SessionRepositoryPromises;

    #[Override]
    protected function repository(): SessionRepository
    {
        return new MemorySessionRepository();
    }
}
