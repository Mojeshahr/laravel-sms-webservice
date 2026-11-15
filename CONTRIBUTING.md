# Contributing

Maintainer notes for this repository: the rules that keep it consistent with the
other repositories in this organisation and with the documentation site.

If you came here to use this repository rather than change it, read `AGENTS.md`
instead.

## Rule one: the reader's Laravel app is the only dependency

Every example is a self-contained Artisan command built on the `Http` facade,
which ships with the framework. No package is installed, there is no
`composer.json` here, and nothing is pulled from Packagist. The reader copies
one file into `app/Console/Commands/` and runs it:

```bash
php artisan payam-resan:send-bulk
```

The same rule rules out helpers shared between the examples. A trait or a
service class defined next door means nothing to somebody reading one file on
the documentation site, so each file repeats the request and the response check
in full.

This repository is not a Laravel application and must not become one. There is
no `app/`, no `bootstrap/`, no `composer.json` and no `artisan`. It is a folder
of files meant to be copied out.

## Rule two: the file name and the class name deliberately disagree

The file is `send-bulk.php` because the documentation generator matches a file
to a reference page by its kebab-case slug. The class inside is
`PayamResanSendBulk` because Laravel discovers commands through PSR-4, which
wants the file named after the class.

Both are right and they cannot be reconciled, so the reader renames the file on
the way in. Every doc block says which name to copy it to. Keep both halves in
step when adding a method: the slug matches the reference page, the class name
is `PayamResan` plus the method in StudlyCase, and the command signature is
`payam-resan:` plus the slug.

## Rule three: config(), never env()

The key is read with `config('services.payam_resan.key')`. Calling `env()`
outside a config file is the oldest bug in Laravel deployment: after
`php artisan config:cache` the environment is no longer consulted and `env()`
returns `null`, so the example would post an empty key and the reader would
chase an invalid-key error that has nothing to do with their key.

The config entry itself belongs in the reader's own `config/services.php`,
which is what that file is for. Do not add a `config/` folder here; the README
shows the block to paste.

## Rule four: the examples are the documentation

Each file carries `// docs:start` and `// docs:end`. The region between them is
lifted verbatim into the method's page on docs.payam-resan.com, so it is read by
people who have never seen this repository.

Two consequences:

- **Full-line comments are stripped** when the region is lifted. Anything the
  reader must see has to be code. The `Success` check is an `if`, not a note.
- The file name matches the reference page slug exactly: `send-bulk.php`,
  `status-by-user-trace-id.php`. A path with two variants gets two files, the
  plain name for `POST` and a `-get` suffix for `GET`.
- Keep the marker lines exactly `// docs:start` and `// docs:end`.

The doc block, which names the class to copy the file to, sits above
`docs:start` on purpose. It is instructions for this repository and would only
be noise on the documentation page.

The full contract lives in the `handbook` repository, section `docs-site`, file
`code-samples.md`.

## Rule five: check Success, never the status code

The service answers `200` to everything, including a wrong key and an empty
account, so `$response->successful()` proves nothing:

```php
if (! $response->json('Success')) {
    $this->error("ناموفق. کد {$response->json('ErrorCode')}: {$response->json('Error')}");

    return self::FAILURE;
}
```

Read the envelope with `$response->json('Success')` rather than
`$response->json()['Success']`. The first goes through `data_get`, so a reply
that is not the usual envelope prints a readable message instead of an
undefined-key warning. A wrong path is exactly that case: it answers `404` with
a body carrying only `Message`.

A network failure is a different thing from a failed request. Laravel throws
`ConnectionException` on a timeout or a refused connection, and an example that
lets it escape shows the reader a stack trace instead of a sentence, so every
file catches it and returns `self::FAILURE`.

## Rule six: a version is a folder

A new service version means a new `examples/v<n>/`. No file inside an existing
version folder is moved or renamed; older versions still have users.

## Secrets

No key, no real phone number and no customer name goes into a file here, not
even a dead one. Example numbers are `9121112222` upward and the example key is
`123456-XXXXXXXXXXXXXXX`, which appears only in `.env.example`.

## Layout

| Path | What it holds |
|---|---|
| `examples/v3/` | one self-contained Artisan command per service operation |
| `.env.example` | the environment variables the config entry reads |

## Before every commit

Use the same PHPCS rules as the approved plain PHP examples: PSR-12 and short
arrays (`[]`), configured in `phpcs.xml.dist`. Keep Laravel's HTTP facade and
`config()` credential reads. Each command hardcodes
`$baseUrl = 'https://www.payam-resan.com/api/V3'` inside `handle()` and appends
`/<Method>`; no base URL environment setting or shared helper is needed.

```bash
phpcs
for f in examples/v3/*.php; do php -l "$f"; done
php -l tests/v3-examples.php
```

Run PHPCS from the repository root so it discovers the local ruleset. Configure
editor integrations to use it as well; WordPress standards do not apply.

Run the offline regression checks using the autoloader from an existing Laravel
application. They use an isolated config container and Laravel's `Http::fake()`;
the application's `.env`, boot process, and actual API credentials are not used:

```bash
php tests/v3-examples.php /path/to/laravel-app/vendor/autoload.php
```

The checks cover all 13 commands, request methods and encoding, the new concat
fields, success and failure exits, HTTP 200 API errors, connection failures,
unexpected JSON/non-JSON replies, HTTP 429, nullable response fields, and delivery
and template status branches. Unexpected outbound requests are blocked. No
Laravel application or Composer dependency files belong in this repository.

For manual sandbox checks, set the command's hardcoded `$baseUrl` to
`https://www.payam-resan.com/api/V3SandBox`, without a trailing slash. No message
goes out or credit is spent. `TokenList` returns mock templates there.

## Git

Semantic messages, `type(scope): subject`, with no explanatory body and no
attribution trailer. Commits here are authored as Payam Resan.
