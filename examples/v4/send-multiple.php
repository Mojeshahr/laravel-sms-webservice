<?php

/**
 * ‏SendMultiple - متن و خط فرستنده جدا برای هر گیرنده.
 *
 * برای پیام‌های شخصی‌سازی‌شده که یک متن مشترک ندارند.
 * این متد در sandbox ارائه نمی‌شود؛ فقط روی سرور عملیاتی در دسترس است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4SendMultiple.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:send-multiple
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4SendMultiple extends Command
{
    protected $signature = 'payam-resan:v4:send-multiple';

    protected $description = 'متن و خط فرستنده جدا برای هر گیرنده.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        $sender = (int) config('services.payam_resan.sender');

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendMultiple',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'recipients' => [
                            [
                                'sender' => $sender,
                                'destination' => 9121112222,
                                'text' => 'آقای محمدی، سفارش شما ارسال شد.',
                                'userTraceId' => '1001',
                            ],
                            [
                                'sender' => $sender,
                                'destination' => 9121113333,
                                'text' => 'خانم رضایی، سفارش شما ارسال شد.',
                                'userTraceId' => '1002',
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
        }

        return self::SUCCESS;
    }
}
// docs:end
