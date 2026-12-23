<?php

declare(strict_types=1);

namespace EugeneErg\Sessions;

use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Carries the token between the browser and the server. The scripts of the page do not see it, it goes only over HTTPS,
 * and a form of another site does not send it.
 */
final readonly class SessionCookie
{
    /**
     * @param string $name     "__Host-" makes the browser refuse a cookie of a subdomain or without HTTPS
     * @param bool   $isSecure false only for a development without HTTPS; the name must be without "__Host-" then
     *
     * @throws InvalidArgumentException
     */
    public function __construct(private string $name = '__Host-session', private bool $isSecure = true)
    {
        if (preg_match('/^[\w-]+$/D', $name) !== 1) {
            throw new InvalidArgumentException('The name of a cookie is of letters, digits, "_" and "-".');
        }

        if (!$isSecure && str_starts_with($name, '__')) {
            throw new InvalidArgumentException("A browser takes no {$name} without HTTPS: name it otherwise.");
        }
    }

    /** The token for {@see Sessions::find()}; empty when there is none, and nobody has such a token. */
    public function read(ServerRequestInterface $request): string
    {
        $token = $request->getCookieParams()[$this->name] ?? '';

        return \is_string($token) ? $token : '';
    }

    public function write(ResponseInterface $response, StartedSession $started): ResponseInterface
    {
        return $this->set($response, $started->token, $started->endsAt->getTimestamp() - $started->session->startedAt->getTimestamp());
    }

    public function clear(ResponseInterface $response): ResponseInterface
    {
        return $this->set($response, '', 0);
    }

    private function set(ResponseInterface $response, string $value, int $seconds): ResponseInterface
    {
        return $response
            ->withAddedHeader('Set-Cookie', "{$this->name}={$value}; Path=/; Max-Age={$seconds}; HttpOnly; SameSite=Lax" . ($this->isSecure ? '; Secure' : ''))
            ->withHeader('Cache-Control', 'no-store')
        ;
    }
}
