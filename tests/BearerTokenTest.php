<?php

declare(strict_types=1);

namespace EugeneErg\Sessions\Tests;

use EugeneErg\Sessions\BearerToken;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
#[CoversNamespace('EugeneErg\Sessions')]
final class BearerTokenTest extends TestCase
{
    /** @param null|list<string>|string $header */
    #[DataProvider('provideATokenIsInTheHeaderCases')]
    public function testATokenIsInTheHeader(string $expected, array|string|null $header): void
    {
        $request = (new ServerRequest('GET', '/', $header === null ? [] : ['Authorization' => $header]))->withCookieParams(['__Host-session' => 'of-the-cookie']);

        self::assertSame($expected, (new BearerToken())->read($request));
    }

    /** @return iterable<string, array{string, null|list<string>|string}> */
    public static function provideATokenIsInTheHeaderCases(): iterable
    {
        yield 'it is there' => ['5f1c', 'Bearer 5f1c'];

        yield 'the scheme is of any case' => ['5f1c', 'bearer  5f1c'];

        yield 'nothing: the cookie is not looked at' => ['', null];

        yield 'no token' => ['', 'Bearer'];

        yield 'two headers are nobody\'s token' => ['one, Bearer two', ['Bearer one', 'Bearer two']];

        yield 'another scheme' => ['', 'Basic YTpi'];

        yield 'another scheme that ends so' => ['', 'Not-Bearer 5f1c'];
    }
}
