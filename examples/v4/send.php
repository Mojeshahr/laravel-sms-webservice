<?php

/**
 * ‏Send - یک متن از یک خط به چند گیرنده.
 *
 * برخلاف Send نسخه ۳، این متد POST است و گیرندگان آرایه‌اند.
 * شناسه پی‌گیری هر گیرنده را از رکورد پایگاه داده خودتان بردارید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4Send.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:send
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4Send extends Command
{
    protected $signature = 'payam-resan:v4:send';

    protected $description = 'یک متن از یک خط به چند گیرنده.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/Send',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'sender' => (int) config('services.payam_resan.sender'),
                        'text' => 'سفارش شما ثبت شد.',
                        'recipients' => [
                            ['destination' => 9121112222, 'userTraceId' => '1001'],
                            ['destination' => 9121113333, 'userTraceId' => '1002'],
                        ],
                        // وقت محلی تهران، بدون پسوند منطقه زمانی؛ null یعنی فوری.
                        'sendTime' => null,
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
