<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use DateTimeImmutable;

/** Somebody has signed in, somewhere. */
final readonly class Session
{
    /**
     * @param string            $id        names it in a list; it opens nothing, so it may be shown to its owner
     * @param string            $owner     the id of the user in your application
     * @param null|string       $origin    where it was started, for the owner to recognize: "Chrome, Berlin"
     * @param DateTimeImmutable $seenAt    when it was used last; it may be late by {@see Lifetime::$step}
     * @param DateTimeImmutable $expiresAt it is over at this moment, unless it is used before
     */
    public function __construct(
        public string $id,
        public string $owner,
        public ?string $origin,
        public DateTimeImmutable $startedAt,
        public DateTimeImmutable $seenAt,
        public DateTimeImmutable $expiresAt,
    ) {}
}
