<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use DateTimeImmutable;
use SensitiveParameter;

/** What {@see Sessions::start()} gives. The token is nowhere else: only the browser keeps it. */
final readonly class StartedSession
{
    /** @param DateTimeImmutable $endsAt it is not longer than that, however often it is used */
    public function __construct(#[SensitiveParameter] public string $token, public Session $session, public DateTimeImmutable $endsAt) {}
}
