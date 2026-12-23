<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use DateTimeImmutable;

/**
 * Where the sessions are kept. Testing\SessionRepositoryPromises holds the tests of what is asked here.
 *
 * It need not look at the time: an expired session is told apart by {@see Sessions}.
 */
interface SessionRepository
{
    public function add(Session $session): void;

    public function find(string $id): ?Session;

    /** @return list<Session> in any order */
    public function ofOwner(string $owner): array;

    /**
     * Must not bring back a session that is removed at the same moment: change it, do not write it anew.
     *
     *     UPDATE sessions SET seen_at = :seen_at, expires_at = :expires_at WHERE id = :id
     */
    public function prolong(string $id, DateTimeImmutable $seenAt, DateTimeImmutable $expiresAt): void;

    /** @return bool whether the owner had it; a session of another is not touched */
    public function remove(string $owner, string $id): bool;

    /**
     * @param null|string $except the id of the one to leave
     *
     * @return int how many are removed
     */
    public function removeOfOwner(string $owner, ?string $except): int;

    /** @return int how many are removed of those whose expiresAt is not after the moment */
    public function removeExpired(DateTimeImmutable $now): int;
}
