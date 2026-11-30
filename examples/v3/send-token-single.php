<?php

/**
 * SendTokenSingle - ارسال قالب به یک شماره، با بدنه JSON.
 *
 * مسیر معمول رمز یک‌بارمصرف. خط فرستنده ورودی ندارد؛ سامانه آن را از
 * روی خود قالب برمی‌دارد. همین واریانت POST را به کار ببرید، نه GET:
 * در GET هم کلید حساب و هم خود رمز داخل نشانی و لاگ وب‌سرور می‌نشینند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendTokenSingle.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-token-single
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendTokenSingle extends Command
{
    protected $signature = 'payam-resan:send-token-single';

    protected $description = 'ارسال قالب به یک شماره';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendTokenSingle', [
                        'ApiKey' => config('services.payam_resan.key'),

                        // کلید قالبِ تأییدشده. با token-list آن را پیدا کنید.
                        'TemplateKey' => 'verifycode',
                        'Destination' => 9121112222,

                        // جای‌گاه {1} قالب. تا p10 پشتیبانی می‌شود و فقط به تعداد
                        // جای‌گاه‌های خود قالب بفرستید.
                        'p1' => '123456',
                    ]
                );
        } catch (ConnectionException $e) {
            $this->error('خطای شبکه: ' . $e->getMessage());

            return self::FAILURE;
        }

        // سرویس همیشه HTTP 200 می‌دهد، حتی وقتی درخواست شکست خورده. موفقیت را
        // فقط از فیلد Success بخوانید.
        if (! is_bool($response->json('Success'))) {
            $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

            return self::FAILURE;
        }

        if (! $response->json('Success')) {
            $this->error("ناموفق. کد {$response->json('ErrorCode')}: {$response->json('Error')}");

            return self::FAILURE;
        }

        // این متد UserTraceId در ورودی ندارد، پس در پاسخ null برمی‌گردد. اگر
        // شناسه پی‌گیری لازم دارید، SendTokenMulti را حتی برای یک گیرنده هم
        // می‌شود به کار برد.
        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        foreach ($result as $message) {
            $this->line("شناسه {$message['Id']} از خط {$message['Sender']}");
            $this->line("متن نهایی: {$message['FinalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
