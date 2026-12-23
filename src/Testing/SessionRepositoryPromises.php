<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Testing;

use DateTimeImmutable;
use EugeneErg\Sessions\Session;
use EugeneErg\Sessions\SessionRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The tests of a {@see SessionRepository}, for PHPUnit: use the trait in a test of your own.
 *
 * @phpstan-require-extends TestCase
 */
trait SessionRepositoryPromises
{
    /** Empty. */
    abstract protected function repository(): SessionRepository;

    #[Test]
    public function itGivesWhatWasAdded(): void
    {
        $repository = $this->repository();
        $first = self::session('1', 'anna', origin: 'Chrome, Köln');
        $second = self::session('2', 'boris');
        $repository->add($first);
        $repository->add($second);

        self::assertEquals($first, $repository->find('1'));
        self::assertEquals($second, $repository->find('2'));
        self::assertNull($repository->find('3'));
    }

    #[Test]
    public function itGivesTheSessionsOfAnOwner(): void
    {
        $repository = $this->repository();
        $first = self::session('1', 'anna');
        $repository->add($first);
        $repository->add(self::session('2', 'boris'));

        self::assertEquals([$first], $repository->ofOwner('anna'));
        self::assertSame([], $repository->ofOwner('Anna'));
    }

    #[Test]
    public function itProlongsOnlyWhatIsThere(): void
    {
        $repository = $this->repository();
        $repository->add(self::session('1', 'anna', origin: 'Chrome'));
        $repository->add(self::session('2', 'anna'));
        [$seenAt, $expiresAt] = [new DateTimeImmutable('2026-01-03 00:00:00+00'), new DateTimeImmutable('2026-01-04 00:00:00+00')];
        $repository->prolong('1', $seenAt, $expiresAt);
        $repository->prolong('3', $seenAt, $expiresAt);

        self::assertEquals(new Session('1', 'anna', 'Chrome', new DateTimeImmutable('2026-01-01 00:00:00+00'), $seenAt, $expiresAt), $repository->find('1'));
        self::assertEquals(self::session('2', 'anna'), $repository->find('2'));
        self::assertNull($repository->find('3'));
    }

    #[Test]
    public function itRemovesOnlyForTheOwner(): void
    {
        $repository = $this->repository();
        $repository->add(self::session('1', 'anna'));
        $repository->add(self::session('2', 'anna'));

        self::assertFalse($repository->remove('boris', '1'));
        self::assertNotNull($repository->find('1'));
        self::assertTrue($repository->remove('anna', '1'));
        self::assertFalse($repository->remove('anna', '1'));
        self::assertNull($repository->find('1'));
        self::assertNotNull($repository->find('2'));
    }

    #[Test]
    public function itRemovesAllOfAnOwner(): void
    {
        $repository = $this->repository();

        foreach (['1' => 'anna', '2' => 'anna', '3' => 'anna', '4' => 'boris'] as $id => $owner) {
            $repository->add(self::session((string) $id, $owner));
        }

        self::assertSame(2, $repository->removeOfOwner('anna', '2'));
        self::assertCount(1, $repository->ofOwner('anna'));
        self::assertNotNull($repository->find('2'));
        self::assertSame(1, $repository->removeOfOwner('anna', null));
        self::assertNotNull($repository->find('4'));
    }

    #[Test]
    public function itRemovesTheExpired(): void
    {
        $repository = $this->repository();
        $repository->add(self::session('1', 'anna', expiresAt: '2026-01-02 00:00:00+00'));
        $repository->add(self::session('2', 'anna', expiresAt: '2026-01-02 00:00:01+00'));

        self::assertSame(1, $repository->removeExpired(new DateTimeImmutable('2026-01-02 00:00:00+00')));
        self::assertNull($repository->find('1'));
        self::assertNotNull($repository->find('2'));
    }

    private static function session(string $id, string $owner, ?string $origin = null, string $expiresAt = '2026-01-02 00:00:00+00'): Session
    {
        $startedAt = new DateTimeImmutable('2026-01-01 00:00:00+00');

        return new Session($id, $owner, $origin, $startedAt, $startedAt, new DateTimeImmutable($expiresAt));
    }
}
