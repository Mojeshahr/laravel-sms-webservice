# Working with this repository

You are looking at runnable Laravel examples for the **Payam Resan** SMS web
service (`www.payam-resan.com/api/V3` and `www.payam-resan.com/uapi/v4`), an Iranian SMS provider. Someone is
probably asking you to add SMS to their Laravel application.

Each file is an Artisan command, because a command runs as it stands — and the
code inside moves unchanged into a controller, a job or a listener.

## Start here

The files are meant to be copied out, and **renamed on the way in**, because
PSR-4 needs the class name to match:

```bash
cp examples/v3/account-info.php app/Console/Commands/PayamResanAccountInfo.php
php artisan payam-resan:account-info
```

The slug matches the documentation page; the class inside is `PayamResan` plus
the method in StudlyCase. Both are right and they cannot be reconciled in one
name.

Laravel 10 or later on PHP 8.1 or later. No package to install — the only
dependency is the reader's own application.

## V4 integration

Use `examples/v4/` for the 26 V4 commands. Preserve the V3 examples and their
names. The V3 rules below describe V3 field names and codes; do not copy those
values into V4 requests. Both versions use the same `Http` facade,
`config()` credential reads, 30-second timeout and `ConnectionException` catch.
No package, shared helper or extra application setup is required.

```bash
cp examples/v4/get-account-info.php app/Console/Commands/PayamResanV4GetAccountInfo.php
php artisan payam-resan:v4:get-account-info
```

V4 class names start with `PayamResanV4`; signatures start with
`payam-resan:v4:` so both versions can coexist. Each V4 command hardcodes
`https://www.payam-resan.com/uapi/v4` inside `handle()`, without a trailing
slash, and appends the exact operation path. Phonebook and campaign paths are
lowercase. Only the API key and sender line use environment-backed config;
choose template, group and campaign ids directly in the selected example.

- POST JSON uses `apiKey`, `templateKey`, `destination`, `p1` to `p10` or `p`.
  The two GET template variants use `ApiKey`, `TemplateKey`, `Destination`,
  `P1` to `P10` or `P`. Pass query arrays directly to `Http::get()`.
- `Send` and `SendBulk` both use POST and share request/response schemas in V4.
- Require a boolean `success` and the presence of `errorCode`, `error`,
  `moreInfo` and `result`. Print `moreInfo` when the service supplies it for
  an error. HTTP errors may lack this envelope. On success, decode `result`
  with `JSON_BIGINT_AS_STRING` and require an array, as in the PHP reference.
- Message, tracking, group and campaign ids stay strings, including arrays in
  status requests. Use `userTraceId` where supported and check its status
  after an uncertain outcome before resending. The two single-template methods
  have no tracking-id input; use `SendTokenMulti` with one recipient if needed.
- `SendOtp` and `SendVoiceOtp` accept 4–8 digit codes without a dedicated
  template. Voice also accepts landlines; `repeat: true` increases cost.
  API error `20` is the daily/nightly OTP quota, separate from HTTP `429`
  throttling. Template statuses are `1` pending, `2` approved, `3` rejected
  and `4` permanently rejected.
- Inbox sender is `from`; returned messages are marked read, so persist them
  in a scheduled command. Check phonebook row `errors` even if outer `success`
  is true; the contact commands return failure when row errors remain.
- Times are Tehran local time (`UTC+03:30`), without `Z` or an offset.
  Date-time fields use `YYYY-MM-DDTHH:mm:ss`, optionally with fractions;
  inbox `time` uses `yyyy-MM-dd HH:mm:ss`.
- Review draft `canAfford`, `readyToSubmit` and `issues` before finalization.
  Failed finalization keeps the draft; failed submit deletes the draft it
  created. A missing response `scheduledAt` does not establish sending time.
  Pages start at `1`; use `totalPages` and wait for `recipientsSeeded: true`
  before requesting recipients. Campaign recipient and message delivery status
  codes use separate tables. Amounts are in rials.

For sandbox checks, change the copied command's `$baseUrl` to
`https://www.payam-resan.com/uapi/v4/sandbox`, without a trailing slash.
`SendMultiple` is unavailable there; HTTP `404`/`405` is not success.
Sandbox results do not prove production key validity, permissions or delivery.
Do not run production sending commands as routine checks.

## V3 rules

## Rule 1: `config()`, never `env()`

This is the oldest bug in Laravel deployment and it will look like a key
problem. After `php artisan config:cache` the environment is no longer
consulted, so `env()` called outside a config file returns `null`, the example
posts an empty key, and the user chases an invalid-key error that has nothing to
do with their key.

Put the credentials in `config/services.php`:

```php
'payam_resan' => [
    'key' => env('PAYAM_RESAN_API_KEY'),
    'sender' => env('PAYAM_RESAN_SENDER'),
],
```

and read them as `config('services.payam_resan.key')`. That file is where
credentials for third-party services belong. The values live in the app's
`.env`, which is git-ignored.

## Rule 2: `Success`, never the HTTP status

Normal V3 operations return `200`; the two `SendTokenSingleConcatParam` operations also document `429` and `default` responses. A non-2xx response may not have the normal envelope. `$response->successful()` proves nothing.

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

Use `$response->json('Success')`, not `$response->json()['Success']`. The first
goes through `data_get`, so a reply that is not the usual envelope prints a
readable message instead of an undefined-key warning — and that case is real: a
wrong path answers `404` with a body carrying only `Message`.

`ErrorCode` is only meaningful when `Success` is false.

After a successful response, decode `Result` with PHP's built-in
`json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result']`.
Laravel 10's default JSON decoder can round identifiers above `PHP_INT_MAX`;
the flag preserves those values as strings, as in the tested PHP examples.

## Rule 3: catch `ConnectionException` separately

Every example wraps the call, and it is not decoration:

```php
use Illuminate\Http\Client\ConnectionException;
```

A network failure is a different thing from a request the service rejected. Let
it escape and the user sees a stack trace instead of a sentence. More
importantly, a connection failure means the outcome is **unknown** — see Rule 6
before retrying.

In a queued job, let the queue own the retry. Three things must survive when you
lift this code into a job: reading the key through `config()`, checking
`Success`, and handling `ConnectionException`.

```php
class SendVerificationSms implements ShouldQueue
```

Each command hardcodes `$baseUrl = 'https://www.payam-resan.com/api/V3'`
inside `handle()` and appends `/<Method>`. Keep the base URL in the command;
only the key and sender line belong in environment-backed configuration.

## Rule 4: the `Http` facade, and encoding exactly once

`Http::acceptJson()->timeout(30)->post($url, $payload)` — the framework's own
client, Guzzle underneath, never referenced directly.

The second argument of `Http::get()` already encodes the query once. Encode it
beforehand as well and the recipient sees `%D8` characters instead of readable
text.

One shape to watch: `Send` wants `Recipients` as a comma-separated **string**,
not an array, unlike `SendBulk`.

## Rule 5: pick the right method

| The user wants | Use | File |
|---|---|---|
| one text to many people | `SendBulk` | `send-bulk.php` |
| a different text per person | `SendMultiple` | `send-multiple.php` |
| a template with semicolon parameters | `SendTokenSingleConcatParam` | `send-token-single-concat-param` example |
| a one-time password or code | `SendTokenSingle` | `send-token-single.php` |
| a template with semicolon-separated values | `SendTokenSingleConcatParam` | `send-token-single-concat-param.php` |
| a template to many people | `SendTokenMulti` | `send-token-multi.php` |
| delivery status | `StatusByUserTraceId` | `status-by-user-trace-id.php` |
| balance and sender lines | `AccountInfo` | `account-info.php` |

**A one-time password goes through a template**, not free text — that is the
usual route for OTP, and the template fixes the sender line, which is why
`SendTokenSingle` takes no `Sender`. `token-list.php` lists the account's
templates; `Status` `2` means approved and sendable, `1` awaiting review, `3`
rejected.

**Prefer `SendBulk` over `Send`.** `Send` is a `GET`: the key ends up in the
URL, the web server access log and the `Referer` header. Same for
`send-token-single-get.php`.

## Rule 6: phone numbers, the 99 cap, and `UserTraceId`

The service wants `9121112222` or `989121112222`. Users type `09121112222` or
`+989121112222`. Normalise before sending, or you get error `13`. Ninety-nine
recipients per request is the ceiling for `SendBulk`, `SendMultiple` and
`SendTokenMulti`.

Always send a `UserTraceId` — the model's primary key is the natural choice.
After a timeout or error `100`, resending blind may send twice;
`StatusByUserTraceId` is the only safe way to learn whether the message was
registered. `StatusCode === 8` there means the id is not in the account, so it
is safe to send again.

`SendTokenSingle` and `SendTokenSingleConcatParam` have no such input. If a
trace id is needed for an OTP, use `SendTokenMulti` with a single recipient.

## Rule 7: know which errors are worth retrying

These never succeed on retry — fix the cause; retrying only burns the rate limit
until the account hits error `20`, and in a queued job that means the job will
exhaust its attempts for nothing:

`1`, `2`, `3`, `6`, `8`, `9`, `10`, `11`, `12`, `13`, `14`, `19`

`19` is an empty balance; `10` means the server's IP is not on the account's
allowlist — common right after a deployment moves. Treat any unknown code the
way you treat `100`: unclear outcome, check with `StatusByUserTraceId` before
resending. Consider `$this->fail()` rather than throwing for these, so the queue
does not retry a call that cannot succeed.

## Rule 8: delivery status is a poll, not a callback

Status codes `0`, `1`, `2`, `3` and `10` mean still in flight — query again
later, and not more often than every few minutes or you will hit error `20`. A
scheduled command every minute is the usual way people trip this. Everything
else is final. Branch on `StatusCode`, never on the `Status` text, which is
Persian prose meant for humans and can change.

## Rule 9: `GetInbox` consumes what it returns

Each `GetInbox` call retrieves the current entire inbox and permanently removes the returned messages. A later call cannot retrieve them again. Never wire it to a route:
every request consumes unread messages permanently. It belongs in a scheduled
command that writes straight to the database.

The sender field is called `Form`, not `From`. That is the service's spelling,
not a typo in the example.

## Testing without spending credit

Change the command's `$baseUrl` to `https://www.payam-resan.com/api/V3SandBox`,
without a trailing slash. No message is sent and no credit is spent.
`TokenList` returns mock templates there, rather than the account's real ones.

The sandbox is a simulator, not a mirror of the account: credit is always
`1234567`, sender lines are invented, and **it accepts any key**. Success there
proves nothing about the user's real key.

## Where the authoritative answers are

- Method reference and error tables: <https://docs.payam-resan.com>
- Machine-readable OpenAPI: <https://github.com/Mojeshahr/sms-webservice-spec>
- Plain PHP, outside Laravel:
  [php-sms-webservice](https://github.com/Mojeshahr/php-sms-webservice)

If the spec and these examples ever disagree, the spec wins — report it as a bug
rather than guessing.
