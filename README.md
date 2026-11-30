<div align="center">

<a href="https://payam-resan.com">
  <img src=".github/assets/logo.svg" width="64" height="64" alt="پیام رسان">
</a>

<h1>نمونه‌کدهای Laravel وب‌سرویس پیام رسان</h1>

اتصال به وب‌سرویس <a href="https://payam-resan.com"><b>پنل پیامکی پیام رسان</b></a> با Laravel<br>
یک دستور آرتیسان قابل اجرا به‌ازای هر متد سرویس، بدون هیچ پکیج اضافه

[![API](https://img.shields.io/badge/API-V3-0a7cbd)](https://payam-resan.com)
[![Laravel](https://img.shields.io/badge/Laravel-10%2B-ff2d20)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)](https://php.net)
[![Dependencies](https://img.shields.io/badge/dependencies-none-2ea44f)](#شروع-سریع)
[![License](https://img.shields.io/badge/license-MIT-6e7781)](LICENSE)

<b>فارسی</b> · <a href="README.en.md">English</a>

</div>

<sub>دنبال زبان دیگری هستید؟ همین نمونه‌ها برای زبان‌های دیگر هم در
‏[github.com/Mojeshahr](https://github.com/Mojeshahr) هست.</sub>

---

## شروع سریع

سه قدم دارد و هر سه در پروژه لاراولی خودتان انجام می‌شوند.

**یک.** بند زیر را به آرایه‌ای که `config/services.php` برمی‌گرداند اضافه کنید.
جای درست کلید هر سرویس بیرونی همین فایل است:

```php
'payam_resan' => [
    'key' => env('PAYAM_RESAN_API_KEY'),
    'sender' => env('PAYAM_RESAN_SENDER'),
],
```

**دو.** کلید و خط فرستنده را از پنل کاربری بردارید و در `.env` بگذارید:

```ini
PAYAM_RESAN_API_KEY=123456-XXXXXXXXXXXXXXX
PAYAM_RESAN_SENDER=30004040
```

**سه.** یک نمونه را داخل `app/Console/Commands/` کپی کنید. نام فایل عوض می‌شود
تا با نام کلاس یکی باشد، چون لاراول دستورها را با همین قاعده پیدا می‌کند:

```bash
cp examples/v3/account-info.php ~/my-app/app/Console/Commands/PayamResanAccountInfo.php
cd ~/my-app
php artisan payam-resan:account-info
```

با `account-info` شروع کنید: چیزی ارسال نمی‌کند، اعتباری مصرف نمی‌کند، و اگر
اعتبار و خطوط فعالتان را نشان داد یعنی کلید و اتصال هر دو سالم‌اند.

**نیازمندی:** لاراول نسخه ۱۰ یا بالاتر روی PHP نسخه ۸.۱ یا بالاتر. هیچ پکیجی
نصب نمی‌شود؛ کلاینت `Http` خود لاراول همه کار را می‌کند.

## پیش از ارسال واقعی

نشانی پایه در متد `handle()` هر دستور مستقیماً با مقدار `$baseUrl` برابر
‏`https://www.payam-resan.com/api/V3` نوشته شده است. برای آزمون بدون ارسال
پیامک و مصرف اعتبار، همین مقدار را به `https://www.payam-resan.com/api/V3SandBox`
تغییر دهید. مسیر نسخه را نگه دارید و اسلش پایانی نگذارید. متد `TokenList` در
سرور آزمایشی قالب‌های ساختگی برمی‌گرداند؛ برای دیدن قالب‌های واقعی حساب، سرور
عملیاتی را به کار ببرید.

## متدها

<div dir="rtl">

| نمونه                                                                                        | متد                          | کار                                        |
| -------------------------------------------------------------------------------------------- | ---------------------------- | ------------------------------------------ |
| [account-info.php](examples/v3/account-info.php)                                             | `AccountInfo`                | اعتبار و خطوط فعال                         |
| [send.php](examples/v3/send.php)                                                             | `Send`                       | ارسال ساده با `GET`                        |
| [send-bulk.php](examples/v3/send-bulk.php)                                                   | `SendBulk`                   | یک متن به چند گیرنده، با شناسه پی‌گیری     |
| [send-multiple.php](examples/v3/send-multiple.php)                                           | `SendMultiple`               | متن جدا برای هر گیرنده                     |
| [token-list.php](examples/v3/token-list.php)                                                 | `TokenList`                  | فهرست قالب‌ها                              |
| [send-token-single.php](examples/v3/send-token-single.php)                                   | `SendTokenSingle`            | ارسال قالب به یک شماره                     |
| [send-token-single-get.php](examples/v3/send-token-single-get.php)                           | `SendTokenSingle`            | همان، با `GET`                             |
| [send-token-single-concat-param.php](examples/v3/send-token-single-concat-param.php)         | `SendTokenSingleConcatParam` | ارسال قالب با مقادیر جداشده با نقطه‌ویرگول |
| [send-token-single-concat-param-get.php](examples/v3/send-token-single-concat-param-get.php) | `SendTokenSingleConcatParam` | همان، با `GET`                             |
| [send-token-multi.php](examples/v3/send-token-multi.php)                                     | `SendTokenMulti`             | یک قالب، چند گیرنده                        |
| [status-by-id.php](examples/v3/status-by-id.php)                                             | `StatusById`                 | وضعیت با شناسه سامانه                      |
| [status-by-user-trace-id.php](examples/v3/status-by-user-trace-id.php)                       | `StatusByUserTraceId`        | وضعیت با شناسه خودتان                      |
| [get-inbox.php](examples/v3/get-inbox.php)                                                   | `GetInbox`                   | پیامک‌های رسیده                            |

</div>

متد `SendTokenSingleConcatParam` همان کاربرد `SendTokenSingle` را دارد، ولی
به‌جای `p1` تا `p10`، مقدارهای قالب را در رشته `p` با جداکننده `;` می‌گیرد.
هر دو نمونه از قالب `postcode` و مقدار `BARCODE-AAA;شیراز` استفاده می‌کنند:
بارکد به جای‌گاه `{1}` و شهر به `{2}` می‌رود، حتی اگر `{2}` در متن قالب زودتر
آمده باشد. کلید و مقدارها را با قالب تأییدشده حساب خودتان جایگزین کنید. نمونه
‏GET مقدارها را مستقیم به `Http::get()` می‌دهد تا لاراول فقط یک بار آن‌ها را encode کند.

## چرا دستور آرتیسان

چون قابل اجراست. قطعه‌ای که فقط داخل یک کنترلر معنا دارد را نمی‌شود همان‌طور که
هست آزمود؛ دستور آرتیسان را می‌شود، و همان کدِ داخلش بدون تغییر به کنترلر و جاب
و لیسنر هم منتقل می‌شود.

هر فایل یک کلاس کامل است و به هیچ فایل دیگری در این مخزن وصل نیست، پس کپی‌کردن
یک فایل کافی است.

## استفاده در پروژه خودتان

بدنه `handle()` را بردارید و هر جای دیگری بگذارید. مثلاً در یک جاب که پیامک
تأیید ثبت‌نام را می‌فرستد:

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
            ->post(
              $baseUrl . '/SendTokenSingle', [
                'ApiKey' => config('services.payam_resan.key'),
                'TemplateKey' => 'verifycode',
                'Destination' => (int) $this->mobile,
                'p1' => $this->code,
              ]
            );

        if ($response->json('Success') !== true) {
            throw new \RuntimeException(
                "پیامک ارسال نشد: {$response->json('Error')} (کد {$response->json('ErrorCode')})"
            );
        }
    }
}
```

سه چیز از نمونه‌ها را نگه دارید: خواندن کلید با `config()`، بررسی `Success`، و
رسیدگی به `ConnectionException`. در یک جاب، سپردن تلاش دوباره به صف هم همین کار
را می‌کند.

## چند نکته که وقت‌تان را می‌خرد

**کلید را با `config()` بخوانید، نه با `env()`.** بعد از
‏`php artisan config:cache` دیگر سراغ محیط نمی‌رود و `env()` مقدار `null`
می‌دهد. آن‌وقت درخواست با کلید خالی می‌رود و شما دنبال خطای کلید نامعتبری
می‌گردید که ربطی به کلیدتان ندارد.

**فیلد `Success` را بررسی کنید.** عملیات معمول V3 حتی برای خطای سرویس با
کد `200` پاسخ می‌دهند. هر دو روش `SendTokenSingleConcatParam` پاسخ‌های
کد `429` و `default` هم دارند که ممکن است پاکت معمول را نداشته باشند.
کد وضعیت HTTP به‌تنهایی موفقیت را ثابت نمی‌کند. هر دستور ابتدا بولی بودن
فیلد `Success` را بررسی می‌کند و سپس از مقدار آن تصمیم می‌گیرد.

**پاکت پاسخ را با `$response->json('Success')` بخوانید.** این شکل از `data_get`
رد می‌شود، پس پاسخی که پاکت معمول نباشد پیام خوانا می‌دهد نه اخطار کلید ناموجود.
نشانی اشتباه دقیقاً همین حالت است: `404` می‌دهد با بدنه‌ای که فقط `Message` دارد.

**شناسه‌های بزرگ را دقیق نگه دارید.** نمونه‌ها پس از موفقیت، بخش `Result` را
با پرچم داخلی PHP یعنی `JSON_BIGINT_AS_STRING` می‌خوانند. عددهای بزرگ‌تر از
حد `PHP_INT_MAX` به‌صورت رشته دقیق باقی می‌مانند و با خواندن پیش‌فرض JSON در
لاراول گرد نمی‌شوند.

**پیامک‌های ورودی را بلافاصله ذخیره کنید.** هر فراخوانی `GetInbox` پیام‌های
بازگردانده‌شده را برای همیشه حذف می‌کند. آن را در دستور زمان‌بندی‌شده‌ای به
کار ببرید که پیام‌ها را در پایگاه داده ذخیره کند؛ فراخوانی بعدی آن‌ها را
دوباره برنمی‌گرداند.

**شماره گیرنده صفر ابتدایی ندارد.** یعنی `9121112222` یا با کد کشور
‏`989121112222`. شماره‌ای که با `9` یا `989` شروع نشود کد خطای `13` می‌گیرد.
حداکثر ۹۹ گیرنده در هر درخواست.

**متن را دوباره encode نکنید.** آرگومان دوم `Http::get()` خودش یک بار این کار را
می‌کند. اگر پیش از آن هم `urlencode()` بزنید، پیامک با نویسه‌های `%D8` به گوشی
می‌رسد.

**برای هر گیرنده یک `UserTraceId` یکتا بفرستید.** بعد از یک timeout، این تنها راه
فهمیدن این است که پیامک ثبت شده یا نه.

**وضعیت پیامک بلافاصله نهایی نیست.** از `0` (در صف سامانه) شروع می‌شود و تا `4`
(تحویل به گوشی) چند مرحله جلو می‌رود. بین ارسال و استعلام چند دقیقه فاصله بدهید،
وگرنه به کد خطای `20` می‌خورید.

## امنیت کلید

کلید یک راز است، مثل رمز عبور. هر کسی که داشته باشد می‌تواند از اعتبار شما پیامک
بفرستد.

- در کد ننویسیدش. در `.env` بگذارید که در `.gitignore` هست.
- در جاوااسکریپت سمت مرورگر یا در اپلیکیشن موبایل کامپایل‌شده نگذاریدش.
- برای ارسال، متدهای `POST` را ترجیح بدهید. در `GET` کلید داخل نشانی می‌رود و در
  لاگ وب‌سرور، تاریخچه مرورگر و هدر `Referer` ثبت می‌شود.
- اگر جایی لو رفت، از پنل باطلش کنید و کلید تازه بگیرید.

## ساختار

<div dir="rtl">

| مسیر           | چه چیزی دارد                                                                       |
| -------------- | ---------------------------------------------------------------------------------- |
| `examples/v3/` | یک دستور آرتیسان مستقل به‌ازای هر عملیات سرویس                                     |
| `.env.example` | نمونه متغیرهای محیطی                                                               |

</div>

عدد `v3` در مسیر عمدی است. نسخه تازه سرویس یعنی پوشه `examples/v<n>/` تازه، و
پوشه موجود دست‌نخورده می‌ماند.

## مستندات و پشتیبانی

راهنمای کامل وب‌سرویس در [docs.payam-resan.com](https://docs.payam-resan.com)
است. توصیف ماشین‌خوان OpenAPI هم در
[sms-webservice-spec](https://github.com/Mojeshahr/sms-webservice-spec).

سؤال یا خطایی هست؟ [issue باز کنید](https://github.com/Mojeshahr/laravel-sms-webservice/issues)
یا با [پشتیبانی](https://payam-resan.com) تماس بگیرید.

## مجوز

منتشرشده با مجوز MIT. متن کامل در [`LICENSE`](LICENSE).

<br>
<div align="center">
  <sub>
    <img src=".github/assets/logo.svg" width="16" height="16" alt="" align="top">
    &nbsp;<b>پنل پیامکی پیام رسان - موج شهر</b>&nbsp;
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
