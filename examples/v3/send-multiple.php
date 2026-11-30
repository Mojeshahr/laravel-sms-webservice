<?php

/**
 * SendMultiple - متن و خط فرستنده جدا برای هر گیرنده.
 *
 * برای پیام‌های شخصی‌سازی‌شده که با یک قالب ثابت پوشش داده نمی‌شوند.
 * برخلاف SendBulk، اینجا Text و Sender در سطح هر گیرنده تعریف می‌شوند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendMultiple.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-multiple
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendMultiple extends Command
{
    protected $signature = 'payam-resan:send-multiple';

    protected $description = 'ارسال متن متفاوت به هر گیرنده';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        $sender = (int) config('services.payam_resan.sender');

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendMultiple', [
                        'ApiKey' => config('services.payam_resan.key'),

                        // حداکثر ۹۹ گیرنده، هر کدام با متن خودش.
                        'Recipients' => [
                            [
                                'Sender' => $sender,
                                'Destination' => 9121112222,
                                'Text' => 'آقای محمدی، سفارش شما ارسال شد.',
                                'UserTraceId' => 1001,
                            ],
                            [
                                'Sender' => $sender,
                                'Destination' => 9121113333,
                                'Text' => 'خانم رضایی، سفارش شما ارسال شد.',
                                'UserTraceId' => 1002,
                            ],
                        ],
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

        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        foreach ($result as $message) {
            $this->line("{$message['UserTraceId']} => شناسه {$message['Id']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
