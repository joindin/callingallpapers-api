# callingallpapers.com API

The API that powers [callingallpapers.com](https://callingallpapers.com)

Contributions are welcome. For more information have a look at the
[CONTRIBUTING-file](CONTRIBUTING.md)

There even is a [documentation of the API](https://joindin.github.io/callingallpapers-api).

The API is based on [Slim](https://www.slimframework.com/) 4 and needs PHP 8.6.

## Configuration

Environment variables:

| Variable | Default | Content |
|---|---|---|
| `DB_DSN` | – (required) | PDO DSN, e.g. `sqlite:/data/callingallpapers.sqlite` |
| `DB_USER` | – | database user |
| `DB_PASSWORD` | – | database password |
| `APP_DEBUG` | – | `1` adds the exception with trace to the error log (never to responses) |
| `LOG_LEVEL` | `info` | PSR-3 level; unknown values mean `info`; logs go to stderr |
| `PUBLIC_URL` | `https://api.callingallpapers.com` | base of the problem type URIs |
| `TEMPLATE_CACHE` | – (cache off) | folder for compiled Twig templates; must be writable |

Create or update the database schema with `bin/migrate`. The SQL files in
`migrations/` are portable (SQLite, MySQL/MariaDB, PostgreSQL), so another
database only needs a different `DB_DSN`.

`bin/add-user <name> [<token>]` adds a user that may write to the API.
Without a token it creates a random one and prints it once. In the
container: `podman exec api bin/add-user <name> [<token>]`.

## Errors

Errors are problem details ([RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)),
`application/problem+json`. HTML requests get an HTML page, RSS and calendar
requests plain text. Each `type` URI (`/problems/<name>`) is a page that
explains the error. Every response has an `X-Request-Id` header; errors are
logged with it.

## Development

Everything runs in the PHP 8.6 container from `compose.yml`:

```sh
docker compose run --rm --user "$(id -u):$(id -g)" php composer install
docker compose run --rm --user "$(id -u):$(id -g)" php composer tools-install
docker compose run --rm --user "$(id -u):$(id -g)" php composer test
docker compose run --rm --user "$(id -u):$(id -g)" php composer analyse
docker compose run --rm --user "$(id -u):$(id -g)" php composer cs
```

PHPUnit, PHPStan, PHP_CodeSniffer and the OpenAPI tools each have their own
`composer.json` in `.tools/<tool>/`, so they don't mix with the dependencies
of the API. `composer.json` itself has no dev dependencies.

## OpenAPI

The OpenAPI 3.1 spec is generated from the `#[OA\...]` attributes in `src/`:

```sh
docker compose run --rm --user "$(id -u):$(id -g)" php composer openapi
```

This writes `public/openapi.json` (git-ignored). The version is
`git describe --tags --always`, the server URL is `PUBLIC_URL`.
`bin/openapi <file>` writes to another file.

When `public/openapi.json` exists and has the current version, `composer test`
also checks every request and response of the API tests against it. Otherwise
the tests run without that check and PHPUnit shows a warning with the reason.
