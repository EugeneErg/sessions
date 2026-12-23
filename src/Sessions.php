<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Remembers that somebody has signed in. How he has proved who he is, it does not ask.
 *
 *     $started = $sessions->start($userId, 'Chrome, Berlin');   // the token goes to the browser
 *     $session = $sessions->find($token);                       // whose request it is; null for a guest
 */
final readonly class Sessions
{
    public function __construct(private SessionRepository $repository, private ClockInterface $clock, private Lifetime $lifetime = new Lifetime()) {}

    /**
     * Every sign-in is a session of its own, with a token nobody has seen before.
     *
     * @param null|string $origin for the owner to recognize; never the User-Agent as it is: whoever signs in writes it
     */
    public function start(string $owner, ?string $origin = null): StartedSession
    {
        $now = $this->clock->now();
        $token = bin2hex(random_bytes(32));
        $session = new Session(self::id($token), $owner, $origin, $now, $now, self::after($now, $this->lifetime->idle));
        $this->repository->add($session);

        return new StartedSession($token, $session, self::after($now, $this->lifetime->total));
    }

    /** Whose token it is; null when there is no such session any more. It lives on, as it is used. */
    public function find(#[SensitiveParameter] string $token): ?Session
    {
        $session = $this->repository->find(self::id($token));
        $now = $this->clock->now();

        if ($session === null || !$this->isAlive($session, $now)) {
            return null;
        }

        if ($now->getTimestamp() - $session->seenAt->getTimestamp() < $this->lifetime->step) {
            return $session;
        }

        $expiresAt = min(self::after($now, $this->lifetime->idle), self::after($session->startedAt, $this->lifetime->total));
        $this->repository->prolong($session->id, $now, $expiresAt);

        return new Session($session->id, $session->owner, $session->origin, $session->startedAt, $now, $expiresAt);
    }

    /** @return list<Session> where the owner is signed in, the used last first */
    public function ofOwner(string $owner): array
    {
        $now = $this->clock->now();
        $sessions = array_filter($this->repository->ofOwner($owner), fn(Session $session): bool => $this->isAlive($session, $now));
        usort($sessions, static fn(Session $one, Session $two): int => $two->seenAt <=> $one->seenAt);

        return $sessions;
    }

    /** @return bool whether the owner had it; nobody ends a session of another */
    public function end(string $owner, string $id): bool
    {
        return $this->repository->remove($owner, $id);
    }

    /**
     * Do it when the password is changed or an account is stolen.
     *
     * @param null|string $except the id of the session to leave, the one it is asked from
     *
     * @return int how many are ended
     */
    public function endAll(string $owner, ?string $except = null): int
    {
        return $this->repository->removeOfOwner($owner, $except);
    }

    /** Removes the expired from the storage: they open nothing already. Run it every day. */
    public function forget(): int
    {
        return $this->repository->removeExpired($this->clock->now());
    }

    /** The settings may have become stricter since the session was used. */
    private function isAlive(Session $session, DateTimeImmutable $now): bool
    {
        return $now < min($session->expiresAt, self::after($session->seenAt, $this->lifetime->idle), self::after($session->startedAt, $this->lifetime->total));
    }

    /** The storage has only this, so whoever reads it cannot sign in. The token is random and long: it needs no slow hash. */
    private static function id(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }

    private static function after(DateTimeImmutable $moment, int $seconds): DateTimeImmutable
    {
        return $moment->setTimestamp($moment->getTimestamp() + $seconds);
    }
}
