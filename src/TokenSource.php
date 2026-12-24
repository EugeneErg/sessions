<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use Psr\Http\Message\ServerRequestInterface;

/** Where a request carries its token. An address has one such place, and looks nowhere else. */
interface TokenSource
{
    /** The token for {@see Sessions::find()}; empty when there is none, and nobody has such a token. */
    public function read(ServerRequestInterface $request): string;
}
