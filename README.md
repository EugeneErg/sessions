# eugene-erg/sessions

Remembers who has signed in. It gives a browser or a mobile application a token, tells whose request comes with it, shows a user where they are signed in, and ends any of these sign-ins or all of them.

```bash
composer require eugene-erg/sessions
```

PHP 8.3+, no framework and no storage of its own.

It does not ask how a user has proved who they are: that is for [eugene-erg/auths](https://github.com/EugeneErg/auths) or for your own code. And it is no bag for data: a basket or a language belongs to the application.

## Sign in and out

```php
use EugeneErg\Sessions\{SessionCookie, Sessions};

$sessions = new Sessions($repository, $clock);
$cookie = new SessionCookie();

// the user has proved who they are
$started = $sessions->start($userId, 'Chrome, Berlin');
$response = $cookie->write($response, $started);

// any request after that
$session = $sessions->find($cookie->read($request));   // null for a guest
$session?->owner;                                       // the id of the user

// sign out
$sessions->end($session->owner, $session->id);
$response = $cookie->clear($response);
```

- **Every sign-in is a new session with a new token.** A token that was in the browser before is never taken over, so nobody can prepare one for a victim. Start a new session, and end the old one, when a user gets more rights too.
- **Never put the browser's own words into the origin.** The one who signs in writes the `User-Agent` header. Choose the name out of those you know.
- For an action that needs a fresh proof, such as a change of the password, look at `$session->startedAt`, or ask for the proof again.

## The list of sign-ins

```php
foreach ($sessions->ofOwner($userId) as $one) {
    // $one->origin, $one->startedAt, $one->seenAt, and $one->id === $session->id for the current one
}

$sessions->end($userId, $idFromTheForm);          // false when this user has no such session
$sessions->endAll($userId, $session->id);         // all but the current one: "Sign out everywhere else"
$sessions->endAll($userId);                       // after a password is changed or an account is stolen
```

The id of a session names it and opens nothing, so it may be shown on the page.

## How long

```php
new Sessions($repository, $clock, new Lifetime(idle: 2_592_000, total: 31_536_000, step: 300));
```

| | By default | What it is |
|---|---|---|
| `idle` | 30 days | a session not used for so long is over |
| `total` | a year | it is over then, however often it is used |
| `step` | 5 minutes | how often the storage is told that a session is used; `seenAt` may be late by that |

Make them shorter, and the sessions that are there already obey too.

`$sessions->forget()` removes the expired from the storage. They open nothing even without it, so run it once a day.

## The cookie

`__Host-session`, with `Secure`, `HttpOnly` and `SameSite=Lax`: scripts do not see it, it goes only over HTTPS, a subdomain cannot set it, and a form of another site does not send it. The answer that carries it is not cached.

- **A `GET` must not change anything.** With `SameSite=Lax` a link from another site comes with the cookie.
- **A page on your own subdomain is not another site** for `SameSite`. If strangers may put pages there, check the `Origin` header of the requests that change something.
- For a development without HTTPS: `new SessionCookie('session', isSecure: false)`.

## Where the token is

| `TokenSource` | Who sends it | |
|---|---|---|
| `BearerToken` | any client: a mobile application, another server, a front that keeps the token by itself | `Authorization: Bearer 5f1c…` |
| `SessionCookie` | a browser, by itself | scripts of the page do not see the token |

```php
$bearer = new BearerToken();

$response = $json->answer(['token' => $started->token]);     // at the sign-in, with "Cache-Control: no-store"
$session = $sessions->find($bearer->read($request));         // any request after that
```

**Choose one for an address, or for a group of them.** An address that looks for the token here and there answers who knows whom, when both come.

- Scripts can read a token that the page keeps, and an injected script too. Where that matters, take the cookie.
- An application signs out by `$sessions->end()`, and forgets the token.

## The storage

Implement `SessionRepository`. It gets the hash of a token, never the token: whoever reads your database cannot sign in with it.

```sql
CREATE TABLE sessions (
    id varchar(64) PRIMARY KEY,
    owner varchar(255) NOT NULL,        -- an index: the list of a user is asked by it
    origin varchar(255),
    started_at timestamptz NOT NULL,
    seen_at timestamptz NOT NULL,
    expires_at timestamptz NOT NULL     -- an index: the expired are removed by it
);
```

`prolong()` must be an `UPDATE`: written as "insert or update", it would bring back a session that was ended at the same moment.

Check yours by the tests of the package:

```php
final class MySessionRepositoryTest extends TestCase
{
    use SessionRepositoryPromises;

    protected function repository(): SessionRepository
    {
        return new MySessionRepository(/* an empty table */);
    }
}
```

`Testing\MemorySessionRepository` is for the tests of your application.

## What is promised

Only a major version changes the classes: their methods and the names of the parameters, how a token is hashed, and how long a session lasts by default. `SessionRepository` and `TokenSource` are for you to implement, so they get no new methods in a minor version, and `Session` no new fields. `SessionRepositoryPromises` may get new tests of what is promised already. The texts of the errors may change.

## Development

```bash
composer check   # code style, PHPStan at the highest level, tests, mutation tests
```

## License

MIT
