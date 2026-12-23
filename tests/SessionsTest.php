<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use EugeneErg\Sessions\Lifetime;
use EugeneErg\Sessions\Session;
use EugeneErg\Sessions\Sessions;
use EugeneErg\Sessions\Testing\MemorySessionRepository;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
#[CoversNamespace('EugeneErg\Sessions')]
final class SessionsTest extends TestCase
{
    private MemorySessionRepository $repository;

    private Watch $watch;

    #[Override]
    protected function setUp(): void
    {
        $this->repository = new MemorySessionRepository();
        $this->watch = new Watch();
    }

    public function testATokenTellsWhoHasSignedIn(): void
    {
        $sessions = $this->sessions();
        $first = $sessions->start('anna', 'Chrome, Berlin');
        $second = $sessions->start('anna');

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $first->token);
        self::assertNotSame($first->token, $second->token);
        self::assertEquals($first->session, $sessions->find($first->token));
        self::assertSame(['anna', 'Chrome, Berlin'], [$first->session->owner, $first->session->origin]);
        self::assertNull($sessions->find(''));
        self::assertNull($sessions->find('something'));
    }

    public function testTheStorageDoesNotLetIn(): void
    {
        $started = $this->sessions()->start('anna');

        self::assertStringNotContainsString($started->token, serialize($this->repository->ofOwner('anna')));
        self::assertNull($this->sessions()->find($started->session->id));
    }

    public function testItLivesWhileItIsUsed(): void
    {
        $sessions = $this->sessions();
        $token = $sessions->start('anna')->token;

        $this->watch->wait(99);
        self::assertNotNull($sessions->find($token));
        $this->watch->wait(99);
        $found = $sessions->find($token);
        self::assertEquals($this->watch->now(), $found?->seenAt);
        self::assertEquals($this->repository->ofOwner('anna'), [$found]);
        $this->watch->wait(100);
        self::assertNull($sessions->find($token));
    }

    public function testItIsNotLongerThanTheWholeTime(): void
    {
        $sessions = $this->sessions();
        $started = $sessions->start('anna');

        for ($time = 0; $time < 5; ++$time) {
            $this->watch->wait(50);
            self::assertNotNull($sessions->find($started->token));
        }

        self::assertEquals($started->endsAt, $sessions->find($started->token)?->expiresAt);
        $this->watch->wait(49);
        self::assertNotNull($sessions->find($started->token));
        $this->watch->wait(1);
        self::assertEquals($started->endsAt, $this->watch->now());
        self::assertNull($sessions->find($started->token));
    }

    public function testTheStorageIsNotToldOfEveryRequest(): void
    {
        $sessions = $this->sessions();
        $started = $sessions->start('anna');

        $this->watch->wait(9);
        self::assertEquals($started->session, $sessions->find($started->token));
        self::assertEquals([$started->session], $this->repository->ofOwner('anna'));
        $this->watch->wait(1);
        self::assertEquals($this->watch->now(), $sessions->find($started->token)?->seenAt);
    }

    public function testStricterSettingsAreForTheOldSessionsToo(): void
    {
        $token = $this->sessions()->start('anna')->token;
        $this->watch->wait(20);

        self::assertNull($this->sessions(new Lifetime(idle: 20, total: 300, step: 10))->find($token));
        self::assertNotNull($this->sessions()->find($token));
        $this->watch->wait(20);
        self::assertNull($this->sessions(new Lifetime(idle: 40, total: 40, step: 10))->find($token));
        self::assertNotNull($this->sessions()->find($token));
    }

    public function testTheOwnerSeesHisSessionsAndEndsThem(): void
    {
        $sessions = $this->sessions();
        $old = $sessions->start('anna', 'old');
        $this->watch->wait(60);
        $first = $sessions->start('anna', 'first');
        $this->watch->wait(10);
        $second = $sessions->start('anna', 'second');
        $other = $sessions->start('boris');
        $this->watch->wait(10);
        $sessions->find($first->token);
        self::assertSame(['first', 'second', 'old'], self::origins($sessions->ofOwner('anna')));

        $this->watch->wait(20);
        self::assertSame(['first', 'second'], self::origins($sessions->ofOwner('anna')), 'the old one has expired');
        self::assertSame(1, $sessions->forget());
        self::assertFalse($sessions->end('anna', $old->session->id));

        self::assertFalse($sessions->end('boris', $first->session->id));
        self::assertTrue($sessions->end('anna', $first->session->id));
        self::assertNull($sessions->find($first->token));

        $third = $sessions->start('anna');
        self::assertSame(1, $sessions->endAll('anna', $third->session->id));
        self::assertNull($sessions->find($second->token));
        self::assertNotNull($sessions->find($third->token));
        self::assertSame(1, $sessions->endAll('anna'));
        self::assertNotNull($sessions->find($other->token));
    }

    public function testTheUsualTimes(): void
    {
        $started = (new Sessions($this->repository, $this->watch))->start('anna');

        self::assertSame(['2026-01-31 00:00:00', '2027-01-01 00:00:00'], [$started->session->expiresAt->format('Y-m-d H:i:s'), $started->endsAt->format('Y-m-d H:i:s')]);
        self::assertSame(300, (new Lifetime())->step);
    }

    #[DataProvider('provideWrongTimesAreRefusedCases')]
    public function testWrongTimesAreRefused(int $idle, int $total, int $step): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Lifetime($idle, $total, $step);
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function provideWrongTimesAreRefusedCases(): iterable
    {
        yield 'a step below zero' => [5, 5, -1];

        yield 'a step is the whole time without use' => [5, 5, 5];

        yield 'without use longer than the whole' => [6, 5, 0];
    }

    public function testTimesMayBeEqual(): void
    {
        self::assertSame(0, (new Lifetime(5, 5, 0))->step);
    }

    private function sessions(Lifetime $lifetime = new Lifetime(idle: 100, total: 300, step: 10)): Sessions
    {
        return new Sessions($this->repository, $this->watch, $lifetime);
    }

    /**
     * @param list<Session> $sessions
     *
     * @return list<null|string>
     */
    private static function origins(array $sessions): array
    {
        return array_map(static fn(Session $session): ?string => $session->origin, $sessions);
    }
}
