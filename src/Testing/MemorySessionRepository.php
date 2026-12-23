<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Testing;

use DateTimeImmutable;
use EugeneErg\Sessions\Session;
use EugeneErg\Sessions\SessionRepository;
use Override;

/** For the tests of an application: it forgets all when the process ends. */
final class MemorySessionRepository implements SessionRepository
{
    /** @var array<string, Session> */
    private array $sessions = [];

    #[Override]
    public function add(Session $session): void
    {
        $this->sessions[$session->id] = $session;
    }

    #[Override]
    public function find(string $id): ?Session
    {
        return $this->sessions[$id] ?? null;
    }

    #[Override]
    public function ofOwner(string $owner): array
    {
        return array_values(array_filter($this->sessions, static fn(Session $session): bool => $session->owner === $owner));
    }

    #[Override]
    public function prolong(string $id, DateTimeImmutable $seenAt, DateTimeImmutable $expiresAt): void
    {
        $session = $this->sessions[$id] ?? null;

        if ($session !== null) {
            $this->sessions[$id] = new Session($id, $session->owner, $session->origin, $session->startedAt, $seenAt, $expiresAt);
        }
    }

    #[Override]
    public function remove(string $owner, string $id): bool
    {
        return $this->keep(static fn(Session $session): bool => $session->owner !== $owner || $session->id !== $id) > 0;
    }

    #[Override]
    public function removeOfOwner(string $owner, ?string $except): int
    {
        return $this->keep(static fn(Session $session): bool => $session->owner !== $owner || $session->id === $except);
    }

    #[Override]
    public function removeExpired(DateTimeImmutable $now): int
    {
        return $this->keep(static fn(Session $session): bool => $session->expiresAt > $now);
    }

    /**
     * @param callable(Session): bool $isKept
     *
     * @return int how many are removed
     */
    private function keep(callable $isKept): int
    {
        $before = \count($this->sessions);
        $this->sessions = array_filter($this->sessions, $isKept);

        return $before - \count($this->sessions);
    }
}
