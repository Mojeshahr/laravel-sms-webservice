<?php

/**
 * ‏SendTokenMulti - یک قالب، چند گیرنده.
 *
 * پارامترها به ترتیب شماره جای‌گاه {1} و {2} و ... قرار می‌گیرند.
 * این متد حتی برای یک گیرنده هم userTraceId می‌پذیرد؛ مجوز OTP لازم است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4SendTokenMulti.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:send-token-multi
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4SendTokenMulti extends Command
{
    protected $signature = 'payam-resan:v4:send-token-multi';

    protected $description = 'یک قالب، چند گیرنده.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        // کلید قالب تأییدشده حساب را از GetToken جایگزین کنید.
        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendTokenMulti',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'templateKey' => 'verifycode',
                        'recipients' => [
                            [
                                'destination' => 9121112222,
                                'userTraceId' => '1001',
                                'parameters' => ['123456'],
                            ],
                            [
                                'destination' => 9121113333,
                                'userTraceId' => '1002',
                                'parameters' => ['654321'],
                            ],
                        ],
                    ]
                );
        } catch (ConnectionException $e) {
            $this->error('خطای شبکه: ' . $e->getMessage());

            return self::FAILURE;
        }

        // پاسخ HTTP 200 هم می‌تواند ناموفق باشد؛ خطاهای HTTP ممکن است پاکت معمول را نداشته باشند.
        $envelope = $response->json();

        if (
            ! is_array($envelope)
            || ! is_bool($response->json('success'))
            || array_diff(['errorCode', 'error', 'moreInfo', 'result'], array_keys($envelope)) !== []
        ) {
            $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

            return self::FAILURE;
        }

        if (! $response->json('success')) {
            if ($response->json('moreInfo')) {
                $this->line("جزئیات: {$response->json('moreInfo')}");
            }

            $this->error("ناموفق. کد {$response->json('errorCode')}: {$response->json('error')}");

            return self::FAILURE;
        }

        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['result'];

        if (! is_array($result)) {
            $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

            return self::FAILURE;
        }

        // شناسه‌های پیام و پی‌گیری رشته‌اند؛ آن‌ها را به عدد تبدیل نکنید.
        foreach ($result as $message) {
            $this->line("{$message['userTraceId']} => شناسه {$message['id']}");
            $this->line("پارت: {$message['parts']}، هزینه: {$message['credit']} ریال");
            $this->line("خط: {$message['sender']}، متن نهایی: {$message['finalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
