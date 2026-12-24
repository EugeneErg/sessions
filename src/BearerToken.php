<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use Override;
use Psr\Http\Message\ServerRequestInterface;

/** "Authorization: Bearer ...": any client may send it, and none sends it unasked, as a browser does with a cookie. */
final readonly class BearerToken implements TokenSource
{
    #[Override]
    public function read(ServerRequestInterface $request): string
    {
        return preg_match('/^Bearer +(.+)$/i', $request->getHeaderLine('Authorization'), $found) === 1 ? $found[1] : '';
    }
}
