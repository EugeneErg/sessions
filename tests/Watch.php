<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;

/** A clock which goes when it is told. */
final class Watch implements ClockInterface
{
    public function __construct(private DateTimeImmutable $time = new DateTimeImmutable('2026-01-01 00:00:00+00')) {}

    #[Override]
    public function now(): DateTimeImmutable
    {
        return $this->time;
    }

    public function wait(int $seconds): void
    {
        $this->time = $this->time->setTimestamp($this->time->getTimestamp() + $seconds);
    }
}
