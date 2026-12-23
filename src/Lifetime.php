<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use InvalidArgumentException;

/** How long a session lasts, in seconds. */
final readonly class Lifetime
{
    /**
     * @param int $idle  since it was used last: 30 days
     * @param int $total since the sign-in, however often it is used: a year
     * @param int $step  how often the storage is told that it is used: 5 minutes. With 0, at every request
     *
     * @throws InvalidArgumentException
     */
    public function __construct(public int $idle = 2_592_000, public int $total = 31_536_000, public int $step = 300)
    {
        if ($step < 0 || $step >= $idle || $idle > $total) {
            throw new InvalidArgumentException('A step is shorter than the time without use, and that is not longer than the whole time.');
        }
    }
}
