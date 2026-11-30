<div align="center">

<a href="https://payam-resan.com">
  <img src=".github/assets/logo.svg" width="64" height="64" alt="Payam Resan">
</a>

<h1>Laravel examples for the Payam Resan SMS web service</h1>

Connect to the <a href="https://payam-resan.com"><b>Payam Resan SMS panel</b></a> from Laravel<br>
one runnable Artisan command per API method, no extra packages

[![API](https://img.shields.io/badge/API-V3-0a7cbd)](https://payam-resan.com)
[![Laravel](https://img.shields.io/badge/Laravel-10%2B-ff2d20)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)](https://php.net)
[![Dependencies](https://img.shields.io/badge/dependencies-none-2ea44f)](#quick-start)
[![License](https://img.shields.io/badge/license-MIT-6e7781)](LICENSE)

<a href="README.md">فارسی</a> · <b>English</b>

</div>

<sub>Looking for another language? The same examples exist for the other
languages at [github.com/Mojeshahr](https://github.com/Mojeshahr).</sub>

---

## Quick start

Three steps, all of them inside your own Laravel application.

**One.** Add this entry to the array returned by `config/services.php`. That
file is where credentials for third-party services belong:

```php
'payam_resan' => [
    'key' => env('PAYAM_RESAN_API_KEY'),
    'sender' => env('PAYAM_RESAN_SENDER'),
],
```

**Two.** Take the API key and sender line from your account panel and put them
in `.env`:

```ini
PAYAM_RESAN_API_KEY=123456-XXXXXXXXXXXXXXX
PAYAM_RESAN_SENDER=30004040
```

**Three.** Copy one example into `app/Console/Commands/`. The file gets renamed
to match the class name, because that is how Laravel discovers commands:

```bash
cp examples/v3/account-info.php ~/my-app/app/Console/Commands/PayamResanAccountInfo.php
cd ~/my-app
php artisan payam-resan:account-info
```

Start with `account-info`: it sends nothing, costs no credit, and if it prints
your balance and active sender lines then both the key and the connection are
good.

**Requires** Laravel 10 or later on PHP 8.1 or later. Nothing is installed;
Laravel's own `Http` client does all the work.

## Before you send for real

Each command hardcodes `$baseUrl = 'https://www.payam-resan.com/api/V3'` in
`handle()`. To test without sending SMS or spending credit, change that value
to `https://www.payam-resan.com/api/V3SandBox`. Keep the version path and omit
the trailing slash. `TokenList` returns mock templates there; use production
to list your account's actual templates.

## The methods

| Example | Service method | What it does |
|---|---|---|
| [account-info.php](examples/v3/account-info.php) | `AccountInfo` | Balance and active sender lines |
| [send.php](examples/v3/send.php) | `Send` | A simple send over `GET` |
| [send-bulk.php](examples/v3/send-bulk.php) | `SendBulk` | One text to many recipients, with tracking ids |
| [send-multiple.php](examples/v3/send-multiple.php) | `SendMultiple` | A different text per recipient |
| [token-list.php](examples/v3/token-list.php) | `TokenList` | Your templates and their approval status |
| [send-token-single.php](examples/v3/send-token-single.php) | `SendTokenSingle` | Send a template to one number |
| [send-token-single-get.php](examples/v3/send-token-single-get.php) | `SendTokenSingle` | The same, over `GET` |
| [send-token-single-concat-param.php](examples/v3/send-token-single-concat-param.php) | `SendTokenSingleConcatParam` | Send a template with semicolon-separated values |
| [send-token-single-concat-param-get.php](examples/v3/send-token-single-concat-param-get.php) | `SendTokenSingleConcatParam` | The same, over `GET` |
| [send-token-multi.php](examples/v3/send-token-multi.php) | `SendTokenMulti` | One template, many recipients |
| [status-by-id.php](examples/v3/status-by-id.php) | `StatusById` | Delivery status by the service's id |
| [status-by-user-trace-id.php](examples/v3/status-by-user-trace-id.php) | `StatusByUserTraceId` | Delivery status by your own id |
| [get-inbox.php](examples/v3/get-inbox.php) | `GetInbox` | Messages people sent to your lines |

`SendTokenSingleConcatParam` has the same purpose as `SendTokenSingle`, but
passes the template values in one lowercase `p` string, separated by `;`,
instead of `p1` through `p10`. Both examples use the `postcode` template and
`BARCODE-AAA;شیراز`: the barcode fills `{1}` and the city fills `{2}`, even
when `{2}` appears first in the template text. Replace the template key and
values with your account's approved template. The GET example passes the
values directly to `Http::get()` so Laravel encodes them exactly once.

## Why an Artisan command

Because it runs. A snippet that only makes sense inside a controller cannot be
tried as it stands; an Artisan command can, and the code inside it moves
unchanged into a controller, a job or a listener.

Each file is a complete class with no link to any other file in this
repository, so copying one file is enough.

## Using this in your own project

Lift the body of `handle()` and put it anywhere else. In a job that sends a
sign-up verification code, for instance:

```php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendVerificationSms implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private string $mobile,
        private string $code,
    ) {}

    public function handle(): void
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        $response = Http::acceptJson()
            ->timeout(30)
            ->post($baseUrl . '/SendTokenSingle', [
                'ApiKey' => config('services.payam_resan.key'),
                'TemplateKey' => 'verifycode',
                'Destination' => (int) $this->mobile,
                'p1' => $this->code,
            ]);

        if ($response->json('Success') !== true) {
            throw new \RuntimeException(
                "SMS not sent: {$response->json('Error')} (code {$response->json('ErrorCode')})"
            );
        }
    }
}
```

Keep three things from the examples: reading the key through `config()`,
checking `Success`, and handling `ConnectionException`. Inside a job, leaving
the retry to the queue covers that last one.

## A few things that will save you time

**Read the key with `config()`, never with `env()`.** After
`php artisan config:cache` the environment is no longer consulted and `env()`
returns `null`. The request then goes out with an empty key and you spend the
afternoon chasing an invalid-key error that has nothing to do with your key.

**Check the `Success` field.** Normal V3 operations return `200`, including
API errors. Both `SendTokenSingleConcatParam` variants also document `429` and
`default` responses, which may lack the usual envelope. HTTP status alone does
not prove success. Each command requires a boolean `Success` and checks its value.

**Read the envelope with `$response->json('Success')`.** That form goes through
`data_get`, so a reply that is not the usual envelope gives you a readable
message instead of an undefined-key warning. A wrong URL is precisely that case:
it answers `404` with a body carrying only `Message`.

**Keep large identifiers intact.** After success, the examples decode `Result`
with PHP's built-in `JSON_BIGINT_AS_STRING` flag. Numbers above `PHP_INT_MAX`
remain exact strings instead of being rounded by Laravel's default JSON reader.

**Save inbox messages immediately.** Each `GetInbox` call permanently removes
the messages it returns. Use a scheduled command that saves them to your
database; a later call cannot retrieve them again.

**Recipient numbers carry no leading zero.** Use `9121112222`, or
`989121112222` with the country code. A number that does not start with `9` or
`989` earns error code `13`. Up to 99 recipients per request.

**Do not url-encode the text yourself.** The second argument of `Http::get()`
already does it once; encode it beforehand as well and the recipient sees `%D8`
characters instead of readable text.

**Send a unique `UserTraceId` for every recipient.** After a timeout, it is the
only way to find out whether the message was registered.

**Delivery status is not final immediately.** It starts at `0` (queued in the
system) and moves through several steps to `4` (delivered to the handset).
Leave a few minutes between sending and asking, or you will hit error code `20`.

## Keeping the key safe

The API key is a secret, like a password. Anyone who has it can spend your
credit.

- Never write it in code. Put it in `.env`, which is listed in `.gitignore`.
- Never ship it in browser JavaScript or in a compiled mobile app.
- Prefer the `POST` methods for sending. With `GET`, the key travels inside the
  URL and is recorded in web server logs, browser history and the `Referer`
  header.
- If it leaks, revoke it in the panel and issue a new one.

## Layout

| Path | What it is |
|---|---|
| `examples/v3/` | One self-contained Artisan command per service operation |
| `.env.example` | A template for the environment variables |

The `v3` in the path is deliberate. A new version of the service means a new
`examples/v<n>/`, with the existing folder left alone.

## Documentation and support

The full guide to the web service is at
[docs.payam-resan.com](https://docs.payam-resan.com), and the machine-readable
OpenAPI description is in
[sms-webservice-spec](https://github.com/Mojeshahr/sms-webservice-spec).

Question or bug? [Open an issue](https://github.com/Mojeshahr/laravel-sms-webservice/issues)
or contact [support](https://payam-resan.com).

## License

Released under the MIT license. Full text in [`LICENSE`](LICENSE).

<br>
<div align="center">
  <sub>
    <img src=".github/assets/logo.svg" width="16" height="16" alt="" align="top">
    &nbsp;<b>Payam Resan SMS Panel - Moje Shahr</b>&nbsp;
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset=".github/assets/mojeshahr-dark.svg">
      <img src=".github/assets/mojeshahr-light.svg" width="16" height="16" alt="" align="top">
    </picture>
  </sub>
  <br>
  <sub>
    <a href="https://payam-resan.com">payam-resan.com</a>
    &nbsp;·&nbsp;
    <a href="https://mojeshahr.ir">mojeshahr.ir</a>
  </sub>
</div>
