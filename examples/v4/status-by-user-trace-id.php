<?php

/**
 * ‏StatusByUserTraceId - گزارش تحویل با شناسه خودتان.
 *
 * پس از timeout، پیش از ارسال دوباره، ثبت شدن پیام را اینجا بررسی کنید.
 * کد ۸ یعنی شناسه یافت نشد؛ ۰، ۱، ۲، ۳ و ۱۰ را بعداً دوباره استعلام کنید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4StatusByUserTraceId.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:status-by-user-trace-id
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4StatusByUserTraceId extends Command
{
    protected $signature = 'payam-resan:v4:status-by-user-trace-id';

    protected $description = 'گزارش تحویل با شناسه خودتان.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/StatusByUserTraceId',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'userTraceIds' => ['1001', '1002'],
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

        $pending = [0, 1, 2, 3, 10];

        foreach ($result as $message) {
            if ($message['statusCode'] === 8) {
                $this->line("{$message['userTraceId']}: ثبت نشده");
                continue;
            }

            $again = in_array($message['statusCode'], $pending, true) ? ' (بعداً دوباره بپرسید)' : '';
            $this->line("{$message['userTraceId']}: {$message['status']}$again");
            if ($message['rejectionReason'] !== null) {
                $this->line("دلیل رد: {$message['rejectionReason']}");
            }
        }

        return self::SUCCESS;
    }
}
// docs:end
