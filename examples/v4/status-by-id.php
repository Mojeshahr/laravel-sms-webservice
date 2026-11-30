<?php

/**
 * ‏StatusById - گزارش تحویل با شناسه پیام.
 *
 * شناسه‌ها رشته‌اند. دسته‌ای و با فاصله چند دقیقه بپرسید.
 * شرط را روی statusCode بگذارید، نه شرح فارسی status.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4StatusById.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:status-by-id
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4StatusById extends Command
{
    protected $signature = 'payam-resan:v4:status-by-id';

    protected $description = 'گزارش تحویل با شناسه پیام.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/StatusById',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'ids' => ['516000000000000001', '516000000000000002'],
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
            $again = in_array($message['statusCode'], $pending, true) ? ' (بعداً دوباره بپرسید)' : '';
            $this->line("{$message['id']}: {$message['status']}$again");
            if ($message['rejectionReason'] !== null) {
                $this->line("دلیل رد: {$message['rejectionReason']}");
            }
        }

        return self::SUCCESS;
    }
}
// docs:end
