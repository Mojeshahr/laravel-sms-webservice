<div align="center">

<a href="https://payam-resan.com">
  <img src=".github/assets/logo.svg" width="64" height="64" alt="Payam Resan">
</a>

<h1>Laravel examples for the Payam Resan SMS web service</h1>

Connect to the <a href="https://payam-resan.com"><b>Payam Resan SMS panel</b></a> from Laravel<br>
one runnable Artisan command per API method, no extra packages

[![API](https://img.shields.io/badge/API-V3%20%26%20V4-0a7cbd)](https://payam-resan.com)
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
The credentials below work with both versions; this first command uses V3.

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

Each V3 command hardcodes `$baseUrl = 'https://www.payam-resan.com/api/V3'` in
`handle()`. To test without sending SMS or spending credit, change that value
to `https://www.payam-resan.com/api/V3SandBox`. Keep the version path and omit
the trailing slash. `TokenList` returns mock templates there; use production
to list your account's actual templates.

## The V3 methods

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

## V4 examples

The 26 commands in [examples/v4/](examples/v4/) use the same Laravel HTTP client,
configuration and error handling as V3. Each command sets its production base URL
to `https://www.payam-resan.com/uapi/v4`, without a trailing slash. Start with
the read-only account operation after configuring your credentials above:

```bash
cp examples/v4/get-account-info.php ~/my-app/app/Console/Commands/PayamResanV4GetAccountInfo.php
cd ~/my-app
php artisan payam-resan:v4:get-account-info
```

V4 classes start with `PayamResanV4` and command signatures with `payam-resan:v4:`,
so both versions can be copied into the same application. Rename each file to
match the class, as shown in its doc block. Set the approved `templateKey`,
existing `groupId` or `campaignId` directly in the example that needs it;
only the API key and sender line use environment-backed configuration.
Replace the sample recipients and values before running a sending command.

| Example | HTTP and path | What it does |
|---|---|---|
| [get-account-info.php](examples/v4/get-account-info.php) | `POST /GetAccountInfo` | Balance in rials and allowed sender lines |
| [send.php](examples/v4/send.php) | `POST /Send` | One text to recipients with tracking ids |
| [send-bulk.php](examples/v4/send-bulk.php) | `POST /SendBulk` | One text to multiple recipients |
| [send-multiple.php](examples/v4/send-multiple.php) | `POST /SendMultiple` | A different text per recipient |
| [send-otp.php](examples/v4/send-otp.php) | `POST /SendOtp` | A 4–8 digit SMS code without a dedicated template |
| [send-voice-otp.php](examples/v4/send-voice-otp.php) | `POST /SendVoiceOtp` | A code by voice; also accepts landlines |
| [send-token-multi.php](examples/v4/send-token-multi.php) | `POST /SendTokenMulti` | One template to several recipients |
| [send-token-single.php](examples/v4/send-token-single.php) | `POST /SendTokenSingle` | A template with individual parameters |
| [send-token-single-get.php](examples/v4/send-token-single-get.php) | `GET /SendTokenSingle` | The same, using query parameters |
| [send-token-single-concat-param.php](examples/v4/send-token-single-concat-param.php) | `POST /SendTokenSingleConcatParam` | Semicolon-separated template parameters |
| [send-token-single-concat-param-get.php](examples/v4/send-token-single-concat-param-get.php) | `GET /SendTokenSingleConcatParam` | The same, using query parameters |
| [get-token.php](examples/v4/get-token.php) | `POST /GetToken` | Templates and approval statuses; does not generate a login token |
| [status-by-id.php](examples/v4/status-by-id.php) | `POST /StatusById` | Delivery status by message ids |
| [status-by-user-trace-id.php](examples/v4/status-by-user-trace-id.php) | `POST /StatusByUserTraceId` | Delivery status by your tracking ids |
| [get-inbox.php](examples/v4/get-inbox.php) | `POST /GetInbox` | Unread messages; returned messages are marked read |
| [phonebook-groups.php](examples/v4/phonebook-groups.php) | `POST /phonebook/groups` | List phonebook groups |
| [phonebook-group.php](examples/v4/phonebook-group.php) | `POST /phonebook/group` | Create a group |
| [phonebook-group-with-contacts.php](examples/v4/phonebook-group-with-contacts.php) | `POST /phonebook/group-with-contacts` | Create a group with contacts |
| [phonebook-contacts.php](examples/v4/phonebook-contacts.php) | `POST /phonebook/contacts` | Add or update group contacts |
| [phonebook-contacts-remove.php](examples/v4/phonebook-contacts-remove.php) | `POST /phonebook/contacts/remove` | Remove contacts from a group |
| [campaign-draft.php](examples/v4/campaign-draft.php) | `POST /campaign/draft` | Create a draft and estimate costs without sending |
| [campaign-draft-finalize.php](examples/v4/campaign-draft-finalize.php) | `POST /campaign/draft/finalize` | Finalize a draft for sending |
| [campaign-submit.php](examples/v4/campaign-submit.php) | `POST /campaign/submit` | Create and finalize in one request |
| [campaign-get.php](examples/v4/campaign-get.php) | `POST /campaign/get` | Campaign progress and costs |
| [campaign-search.php](examples/v4/campaign-search.php) | `POST /campaign/search` | Search API-created campaigns, one page at a time |
| [campaign-recipients.php](examples/v4/campaign-recipients.php) | `POST /campaign/recipients` | Campaign recipients and their statuses, one page at a time |

**Use V4 field names.** POST JSON uses `apiKey`, `templateKey`, `destination`,
`p1` through `p10` or `p`. The two GET variants use `ApiKey`, `TemplateKey`,
`Destination`, `P1` through `P10` or `P`; pass the query array directly to
`Http::get()` to encode it once. `Send` and `SendBulk` both use POST and share
the same request and response schemas in V4.

**Read the V4 envelope.** Each command validates a boolean `success` and the
presence of `errorCode`, `error`, `moreInfo` and `result`. API failures include
`moreInfo` when provided. HTTP `200` alone does not prove success, and HTTP
errors may lack the envelope. Message, tracking, group and campaign ids stay
strings, including the `ids` and `userTraceIds` arrays used for status requests.
After an uncertain outcome, check `StatusByUserTraceId` before resending where
tracking is supported. The single-template methods have no tracking-id input;
use `SendTokenMulti` with one recipient when needed.

**OTP and templates are separate choices.** `SendOtp` and `SendVoiceOtp` accept
4–8 digit codes without a dedicated template. Voice `repeat: true` repeats the
code and increases cost. API error `20` means the daily/nightly OTP quota is
exhausted; HTTP `429` is request throttling. `GetToken` template statuses are
`1` pending, `2` approved, `3` rejected and `4` permanently rejected.

**Save inbox messages and check contact errors.** V4's sender field is `from`.
Persist the messages returned by `GetInbox` in a scheduled command because they
are marked read. Phonebook contact updates match existing numbers by `mobile`;
inspect each result's `errors`. The contact commands return failure if row
errors remain, even when the outer `success` is true. Group listing returns
metadata and counts; there is no contact-list operation in this contract.

**Campaigns have a draft stage.** Create a draft, review `canAfford`,
`readyToSubmit` and `issues`, then finalize its `campaignId`. A failed
finalization keeps the draft; failed `campaign/submit` removes the draft it
created. Times use Tehran local time (`UTC+03:30`), with no `Z` or offset:
`YYYY-MM-DDTHH:mm:ss`, optionally with fractional seconds. Inbox `time` uses
`yyyy-MM-dd HH:mm:ss`. A null input `sendTime` requests immediate sending;
a missing response `scheduledAt` does not establish the actual sending time.
Check campaign status and recipient results. Amounts are in rials, and
`reducedCredit` is deducted credit minus refunded credit.

Search and recipient pages start at `page: 1` and continue through `totalPages`;
the server sets page size. Wait for `recipientsSeeded: true` before requesting
recipients. Campaign recipient statuses use a separate table from delivery
statuses. Completed campaign processing does not prove delivery to everyone.

### V4 checks without production sends

In a copy of the chosen command, change only `$baseUrl` to
`https://www.payam-resan.com/uapi/v4/sandbox`, without a trailing slash, and
run that command in your Laravel application. The sandbox sends no real
messages and spends no credit. `SendMultiple` is unavailable there;
HTTP `404` or `405` does not count as success. Sandbox results do not verify
production key validity, account permissions or actual delivery.

## Why an Artisan command

Because it runs. A snippet that only makes sense inside a controller cannot be
tried as it stands; an Artisan command can, and the code inside it moves
unchanged into a controller, a job or a listener.

Each file is a complete class with no link to any other file in this
repository, so copying one file is enough.

## Using the V3 examples in your own project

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

## A few V3 details that will save you time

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
| `examples/v4/` | 26 independent V4 commands, including both template GET variants |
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
