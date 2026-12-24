<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The token of a request, whoever sends it: a browser brings it in the cookie, a mobile application or another server in
 * the header "Authorization: Bearer ...".
 */
final readonly class SessionToken
{
    public function __construct(private SessionCookie $cookie = new SessionCookie()) {}

    /** The token for {@see Sessions::find()}; empty when there is none, and nobody has such a token. */
    public function read(ServerRequestInterface $request): string
    {
        // whoever has sent the header means it: a token that is over makes him a guest, whatever the cookie says
        return preg_match('/^Bearer(?: +(.*))?$/i', $request->getHeaderLine('Authorization'), $found) === 1
            ? $found[1] ?? ''
            : $this->cookie->read($request); // no header, or it is for somebody else: "Basic" of a proxy
    }
}
