<?php

/**
 * StatusByUserTraceId - وضعیت پیامک با شناسه‌هایی که خودتان داده‌اید.
 *
 * اگر UserTraceId را کلید رکورد پایگاه داده خودتان بگذارید، دیگر لازم
 * نیست Id سامانه را ذخیره کنید. این متد راه امن تشخیص ارسال تکراری هم
 * هست: بعد از قطع ارتباط، اول اینجا بپرسید ثبت شده یا نه.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanStatusByUserTraceId.php و اجرا کنید:
 *
 *   php artisan payam-resan:status-by-user-trace-id
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanStatusByUserTraceId extends Command
{
    protected $signature = 'payam-resan:status-by-user-trace-id';

    protected $description = 'وضعیت پیامک با شناسه پی‌گیری خودتان';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/StatusByUserTraceId', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'UserTraceIds' => [1001, 1002],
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
            // کد ۸ یعنی این شناسه در حساب شما نیست. بعد از یک timeout، همین
            // یعنی ارسال ثبت نشده و می‌توانید با خیال راحت دوباره بفرستید.
            if ($message['StatusCode'] === 8) {
                $this->line("{$message['UserTraceId']}: ثبت نشده");

                continue;
            }

            $this->line("{$message['UserTraceId']}: {$message['Status']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
