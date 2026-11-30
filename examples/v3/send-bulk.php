<?php

/**
 * SendBulk - یک متن به چند گیرنده، هر کدام با شناسه پی‌گیری خودتان.
 *
 * روش پیشنهادی برای ارسال عملیاتی. کلید در بدنه درخواست می‌رود نه در
 * نشانی، و برای هر گیرنده UserTraceId می‌پذیرد تا گزارش تحویل را بدون
 * نگه‌داشتن Id سامانه بگیرید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendBulk.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-bulk
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendBulk extends Command
{
    protected $signature = 'payam-resan:send-bulk';

    protected $description = 'ارسال یک متن به چند گیرنده با شناسه پی‌گیری';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendBulk', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'Sender' => (int) config('services.payam_resan.sender'),
                        'Text' => 'سفارش شما ثبت شد.',

                        // حداکثر ۹۹ گیرنده. UserTraceId شناسه خودتان است و در
                        // گزارش‌گیری بعدی همان را پس می‌گیرید، پس معمولاً کلید
                        // رکورد پایگاه داده.
                        'Recipients' => [
                            ['Destination' => 9121112222, 'UserTraceId' => 1001],
                            ['Destination' => 9121113333, 'UserTraceId' => 1002],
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
