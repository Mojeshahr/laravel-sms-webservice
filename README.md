<div align="center">

<a href="https://payam-resan.com">
  <img src=".github/assets/logo.svg" width="64" height="64" alt="پیام رسان">
</a>

<h1>نمونه‌کدهای Laravel وب‌سرویس پیام رسان</h1>

اتصال به وب‌سرویس <a href="https://payam-resan.com"><b>پنل پیامکی پیام رسان</b></a> با Laravel<br>
یک دستور آرتیسان قابل اجرا به‌ازای هر متد سرویس، بدون هیچ پکیج اضافه

[![API](https://img.shields.io/badge/API-V3%20%26%20V4-0a7cbd)](https://payam-resan.com)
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
تنظیمات زیر برای هر دو نسخه است؛ دستور آغازین از نسخه ۳ استفاده می‌کند.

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

نشانی پایه در متد `handle()` هر دستور نسخه ۳ مستقیماً با مقدار `$baseUrl` برابر
‏`https://www.payam-resan.com/api/V3` نوشته شده است. برای آزمون بدون ارسال
پیامک و مصرف اعتبار، همین مقدار را به `https://www.payam-resan.com/api/V3SandBox`
تغییر دهید. مسیر نسخه را نگه دارید و اسلش پایانی نگذارید. متد `TokenList` در
سرور آزمایشی قالب‌های ساختگی برمی‌گرداند؛ برای دیدن قالب‌های واقعی حساب، سرور
عملیاتی را به کار ببرید.

## متدهای نسخه ۳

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

## نمونه‌های نسخه ۴

نمونه‌های [نسخه ۴](examples/v4/) شامل ۲۶ دستور مستقل با همان کلاینت HTTP،
تنظیمات و رسیدگی به خطای لاراولی نسخه ۳ هستند. نشانی پایه عملیاتی در هر دستور
برابر `https://www.payam-resan.com/uapi/v4` است و اسلش پایانی ندارد.
پس از تنظیم کلید و خط فرستنده طبق راهنمای بالا، با دستور استعلام حساب شروع کنید؛
این متد چیزی ارسال نمی‌کند:

```bash
cp examples/v4/get-account-info.php ~/my-app/app/Console/Commands/PayamResanV4GetAccountInfo.php
cd ~/my-app
php artisan payam-resan:v4:get-account-info
```

نام کلاس‌های نسخه ۴ با `PayamResanV4` و نام دستورها با `payam-resan:v4:`
شروع می‌شود، پس هر دو نسخه می‌توانند در یک برنامه لاراولی کنار هم باشند.
نام فایل را هنگام کپی مطابق کلاس و راهنمای ابتدای آن عوض کنید.
کلید قالب تأییدشده در `templateKey` و شناسه واقعی گروه یا کمپین را در
فیلد `groupId` یا `campaignId` همان نمونه جایگزین کنید؛ فقط کلید API و خط
فرستنده از تنظیمات متصل به محیط خوانده می‌شوند. پیش از اجرای دستور ارسال،
شماره‌های نمونه و مقدارها را با ورودی خودتان جایگزین کنید.

<div dir="rtl">

| نمونه | روش و مسیر درخواست | کاربرد |
|---|---|---|
| ‏[get-account-info.php](examples/v4/get-account-info.php) | `POST /GetAccountInfo` | اعتبار به ریال و خطوط مجاز |
| ‏[send.php](examples/v4/send.php) | `POST /Send` | یک متن به گیرندگان با شناسه پی‌گیری |
| ‏[send-bulk.php](examples/v4/send-bulk.php) | `POST /SendBulk` | یک متن به چند گیرنده |
| ‏[send-multiple.php](examples/v4/send-multiple.php) | `POST /SendMultiple` | متن جدا برای هر گیرنده |
| ‏[send-otp.php](examples/v4/send-otp.php) | `POST /SendOtp` | کد پیامکی ۴ تا ۸ رقمی بدون قالب اختصاصی |
| ‏[send-voice-otp.php](examples/v4/send-voice-otp.php) | `POST /SendVoiceOtp` | کد با تماس صوتی؛ شماره ثابت هم پذیرفته می‌شود |
| ‏[send-token-multi.php](examples/v4/send-token-multi.php) | `POST /SendTokenMulti` | یک قالب به چند گیرنده |
| ‏[send-token-single.php](examples/v4/send-token-single.php) | `POST /SendTokenSingle` | قالب با پارامترهای جداگانه |
| ‏[send-token-single-get.php](examples/v4/send-token-single-get.php) | `GET /SendTokenSingle` | همان متد با پارامتر در نشانی |
| ‏[send-token-single-concat-param.php](examples/v4/send-token-single-concat-param.php) | `POST /SendTokenSingleConcatParam` | پارامترهای قالب با جداکننده نقطه‌ویرگول |
| ‏[send-token-single-concat-param-get.php](examples/v4/send-token-single-concat-param-get.php) | `GET /SendTokenSingleConcatParam` | همان متد با پارامتر در نشانی |
| ‏[get-token.php](examples/v4/get-token.php) | `POST /GetToken` | قالب‌ها و وضعیت تأیید؛ توکن ورود تولید نمی‌کند |
| ‏[status-by-id.php](examples/v4/status-by-id.php) | `POST /StatusById` | وضعیت تحویل با شناسه پیام |
| ‏[status-by-user-trace-id.php](examples/v4/status-by-user-trace-id.php) | `POST /StatusByUserTraceId` | وضعیت تحویل با شناسه پی‌گیری خودتان |
| ‏[get-inbox.php](examples/v4/get-inbox.php) | `POST /GetInbox` | پیام‌های خوانده‌نشده؛ پیام‌های بازگشتی خوانده‌شده می‌شوند |
| ‏[phonebook-groups.php](examples/v4/phonebook-groups.php) | `POST /phonebook/groups` | فهرست گروه‌های دفترچه تلفن |
| ‏[phonebook-group.php](examples/v4/phonebook-group.php) | `POST /phonebook/group` | ساخت گروه |
| ‏[phonebook-group-with-contacts.php](examples/v4/phonebook-group-with-contacts.php) | `POST /phonebook/group-with-contacts` | ساخت گروه همراه مخاطبان |
| ‏[phonebook-contacts.php](examples/v4/phonebook-contacts.php) | `POST /phonebook/contacts` | افزودن یا ویرایش مخاطبان گروه |
| ‏[phonebook-contacts-remove.php](examples/v4/phonebook-contacts-remove.php) | `POST /phonebook/contacts/remove` | حذف مخاطبان از گروه |
| ‏[campaign-draft.php](examples/v4/campaign-draft.php) | `POST /campaign/draft` | ساخت پیش‌نویس و برآورد هزینه بدون ارسال |
| ‏[campaign-draft-finalize.php](examples/v4/campaign-draft-finalize.php) | `POST /campaign/draft/finalize` | نهایی‌سازی پیش‌نویس برای ارسال |
| ‏[campaign-submit.php](examples/v4/campaign-submit.php) | `POST /campaign/submit` | ساخت و نهایی‌سازی با یک درخواست |
| ‏[campaign-get.php](examples/v4/campaign-get.php) | `POST /campaign/get` | پیشرفت و هزینه کمپین |
| ‏[campaign-search.php](examples/v4/campaign-search.php) | `POST /campaign/search` | جست‌وجوی صفحه‌ای کمپین‌های ساخته‌شده با API |
| ‏[campaign-recipients.php](examples/v4/campaign-recipients.php) | `POST /campaign/recipients` | گیرندگان و وضعیت آن‌ها با صفحه‌بندی |

</div>

**نام فیلدهای نسخه ۴ را رعایت کنید.** بدنه JSON با روش POST از `apiKey`،
فیلد `templateKey`، فیلد `destination` و پارامترهای `p1` تا `p10` یا `p`
استفاده می‌کند. دو روش GET از `ApiKey`، فیلد `TemplateKey`، فیلد `Destination`
و پارامترهای `P1` تا `P10` یا `P` استفاده می‌کنند. آرایه پارامترها را مستقیم
به `Http::get()` بدهید تا فقط یک بار کدگذاری شود. در نسخه ۴ هر دو متد
ارسال `Send` و `SendBulk` با POST و ساختار درخواست و پاسخ یکسان کار می‌کنند.

**پاکت پاسخ نسخه ۴ را بخوانید.** هر دستور بولی بودن `success` و وجود فیلدهای
پاسخ `errorCode`، فیلد `error`، فیلد `moreInfo` و فیلد `result` را بررسی می‌کند.
در خطای سرویس، جزئیات `moreInfo` هم در صورت وجود نمایش داده می‌شود.
کد `200` به‌تنهایی موفقیت را ثابت نمی‌کند و خطای HTTP ممکن است پاکت معمول
را نداشته باشد. شناسه پیام، پی‌گیری، گروه و کمپین را رشته نگه دارید؛ آرایه‌های
شناسه `ids` و `userTraceIds` در درخواست وضعیت هم از رشته تشکیل می‌شوند.
پس از نتیجه نامعلوم، در متدهایی که پی‌گیری دارند، پیش از ارسال دوباره از
متد `StatusByUserTraceId` استعلام بگیرید. دو متد قالب تکی شناسه پی‌گیری ورودی
ندارند؛ در صورت نیاز از `SendTokenMulti` با یک گیرنده استفاده کنید.

**رمز یک‌بارمصرف و قالب دو انتخاب جدا هستند.** متدهای `SendOtp` و
متد `SendVoiceOtp` کد ۴ تا ۸ رقمی را بدون قالب اختصاصی می‌پذیرند.
در تماس صوتی، مقدار `repeat: true` کد را تکرار می‌کند و هزینه را بیشتر می‌کند.
خطای سرویس با کد `20` یعنی سهمیه روزانه یا شبانه OTP تمام شده است؛ کد HTTP
برابر `429` محدودیت نرخ درخواست است. وضعیت قالب در `GetToken` شامل کد `1`
برای انتظار بررسی، کد `2` برای تأیید، کد `3` برای رد و کد `4` برای رد قطعی است.

**پیام ورودی را ذخیره و خطای مخاطب را بررسی کنید.** فیلد فرستنده در نسخه ۴
برابر `from` است. پیام‌های برگشتی `GetInbox` را در دستور زمان‌بندی‌شده ذخیره
کنید، چون خوانده‌شده محسوب می‌شوند. ویرایش مخاطبان، شماره موجود را با فیلد
شماره `mobile` تطبیق می‌دهد؛ آرایه خطاهای `errors` نتیجه را بررسی کنید.
دستورهای افزودن مخاطب با وجود خطای ردیف، حتی با `success` موفق، خروجی ناموفق
می‌دهند. فهرست گروه‌ها اطلاعات گروه و تعداد مخاطبان را می‌دهد؛ در این قرارداد
متدی برای دریافت فهرست مخاطبان گروه وجود ندارد.

**کمپین مرحله پیش‌نویس دارد.** پیش‌نویس را بسازید، مقدار `canAfford` و
مقدار `readyToSubmit` و فهرست `issues` را بررسی کنید، سپس شناسه `campaignId`
را نهایی کنید. شکست نهایی‌سازی، پیش‌نویس را نگه می‌دارد؛ شکست روش
ثبت `campaign/submit`، پیش‌نویسی را که ساخته حذف می‌کند.
زمان‌ها به وقت تهران با اختلاف `UTC+03:30` و بدون `Z` یا پسوند منطقه زمانی
هستند؛ قالب `YYYY-MM-DDTHH:mm:ss` می‌تواند اعشار ثانیه هم داشته باشد.
زمان `time` صندوق ورودی با قالب `yyyy-MM-dd HH:mm:ss` است.
مقدار ورودی `sendTime: null` درخواست ارسال فوری است؛ نبودن مقدار پاسخ
زمان `scheduledAt`، زمان واقعی ارسال را مشخص نمی‌کند. وضعیت کمپین و نتیجه
گیرندگان را بررسی کنید. مبلغ‌ها به ریال هستند و `reducedCredit` برابر مبلغ
کسرشده منهای مبلغ برگشتی است.

صفحه‌های جست‌وجو و گیرندگان از `page: 1` شروع می‌شوند و تا `totalPages`
ادامه دارند؛ اندازه صفحه را سرور تعیین می‌کند. فهرست گیرندگان را پس از
آماده‌شدن با مقدار `recipientsSeeded: true` دریافت کنید. وضعیت گیرنده کمپین
جدول جدا از وضعیت تحویل پیام دارد. پایان پردازش کمپین به معنی تحویل به همه نیست.

### بررسی نسخه ۴ بدون ارسال واقعی

در یک کپی از دستور انتخابی، فقط مقدار `$baseUrl` را به نشانی
سرور آزمایشی `https://www.payam-resan.com/uapi/v4/sandbox` بدون اسلش پایانی
تغییر دهید و دستور را در برنامه لاراولی خودتان اجرا کنید. سرور آزمایشی پیام
واقعی نمی‌فرستد و اعتبار مصرف نمی‌کند. متد `SendMultiple` در این محیط ارائه
نمی‌شود؛ پاسخ `404` یا `405` موفقیت محسوب نمی‌شود. نتیجه آزمایشی، اعتبار کلید
عملیاتی، مجوزهای حساب یا تحویل واقعی پیامک را تأیید نمی‌کند.

## چرا دستور آرتیسان

چون قابل اجراست. قطعه‌ای که فقط داخل یک کنترلر معنا دارد را نمی‌شود همان‌طور که
هست آزمود؛ دستور آرتیسان را می‌شود، و همان کدِ داخلش بدون تغییر به کنترلر و جاب
و لیسنر هم منتقل می‌شود.

هر فایل یک کلاس کامل است و به هیچ فایل دیگری در این مخزن وصل نیست، پس کپی‌کردن
یک فایل کافی است.

## استفاده از نمونه‌های نسخه ۳ در پروژه خودتان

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

## چند نکته نسخه ۳ که وقت‌تان را می‌خرد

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
| ‏`examples/v4/` | ۲۶ دستور مستقل نسخه ۴، شامل هر دو روش GET قالب |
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
