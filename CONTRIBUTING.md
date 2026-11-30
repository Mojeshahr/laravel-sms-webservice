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

For V4, use the same slug under `examples/v4/`, prefix the class with
`PayamResanV4`, and prefix the signature with `payam-resan:v4:`. For example,
`send-bulk.php` becomes `PayamResanV4SendBulk.php` in the application and runs
with `php artisan payam-resan:v4:send-bulk`. This keeps both versions usable
in the same application.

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

Normal V3 operations return `200`; the two `SendTokenSingleConcatParam` operations also document `429` and `default`, and non-2xx replies may lack the normal envelope:

```php
if (! is_bool($response->json('Success'))) {
    $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

    return self::FAILURE;
}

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

Require a boolean `Success` before checking its value. Invalid JSON, missing
envelopes and strings such as `"false"` must return failure. After success,
decode `Result` using PHP's built-in `json_decode` with `JSON_BIGINT_AS_STRING`
so identifiers above `PHP_INT_MAX` keep their exact digits. Keep request paths,
payloads, the HTTP facade and credential handling unchanged.

A network failure is a different thing from a failed request. Laravel throws
`ConnectionException` on a timeout or a refused connection, and an example that
lets it escape shows the reader a stack trace instead of a sentence, so every
file catches it and returns `self::FAILURE`.

V4 uses lowercase `success`, `errorCode`, `error`, `moreInfo` and `result`.
Validate the boolean flag and all envelope keys before reading them. Print
service error details from `moreInfo` when supplied, and require an array
`result` after success. Keep the same safe `json('field')` reads and native
JSON decoding with `JSON_BIGINT_AS_STRING` as V3. An HTTP error body can lack
the normal envelope.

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
| `examples/v4/` | 26 self-contained Artisan commands, including both template GET variants |
| `.env.example` | the environment variables the config entry reads |

## V4 contract

Translate the tested PHP reference's operation paths, request bodies and result
handling into the existing Laravel command pattern. No new dependency or shared
client is needed. Keep the V3 files unchanged.

- The production base URL is `https://www.payam-resan.com/uapi/v4`; append the
  exact operation path, including lowercase phonebook/campaign paths.
- Only the API key and sender line use `config('services.payam_resan...')`.
  Template, group and campaign ids are sample values to replace in the command.
- POST fields use lower camel case. GET template variants use `ApiKey`,
  `TemplateKey`, `Destination`, `P1` to `P10` or `P`. Let `Http::get()` encode
  the query once. `Send` and `SendBulk` both use POST and share schemas.
- Keep all message, tracking, group and campaign ids as strings.
- API error `20` is the OTP quota; HTTP `429` is request throttling. Approved
  templates have status `2`; status `4` is permanently rejected.
- Do not hide phonebook row errors or conflate campaign recipient statuses
  with message delivery statuses. Handle nullable timestamps and unsent
  recipients as in the reference. Campaign pages start at `1`.
- V4 times are Tehran local values without an offset, amounts are in rials,
  and a missing response timestamp does not establish immediate sending.

Keep both READMEs in step and list each V4 operation with its exact HTTP method
and path. Start Persian prose with a right-to-left character or U+200F, keep
code blocks outside RTL containers, and wrap Persian tables in `dir="rtl"`.

## Before every commit

Use the same PHPCS rules as the approved plain PHP examples: PSR-12 and short
arrays (`[]`), configured in `phpcs.xml.dist`. Keep Laravel's HTTP facade and
`config()` credential reads. Each command hardcodes
the version's production `$baseUrl` inside `handle()` and appends its exact
operation path; no base URL environment setting or shared helper is needed.

```bash
phpcs
for f in examples/v3/*.php examples/v4/*.php; do php -l "$f"; done
```

Run PHPCS from the repository root so it discovers the local ruleset. Configure
editor integrations to use it as well; WordPress standards do not apply.

For manual sandbox checks, set the command's hardcoded `$baseUrl` to
`https://www.payam-resan.com/api/V3SandBox`, without a trailing slash. No message
goes out or credit is spent. `TokenList` returns mock templates there.

For V4, use `https://www.payam-resan.com/uapi/v4/sandbox` in a copy of the
selected command. `SendMultiple` is unavailable there; `404`/`405` is not a
passing result. Sandbox checks do not verify production authentication,
permissions or delivery. Do not run production sends as routine checks.

## Git

Semantic messages, `type(scope): subject`, with no explanatory body and no
attribution trailer. Commits here are authored as Payam Resan.
