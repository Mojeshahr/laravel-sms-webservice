<?php

/**
 * ‏GetAccountInfo - اعتبار و خطوط مجاز کلید.
 *
 * برای آزمودن اتصال، این متد را اول اجرا کنید؛ چیزی ارسال نمی‌کند.
 * مبلغ credit به ریال است و availableSenders خطوط مجاز همین کلید هستند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4GetAccountInfo.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:get-account-info
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4GetAccountInfo extends Command
{
    protected $signature = 'payam-resan:v4:get-account-info';

    protected $description = 'اعتبار و خطوط مجاز کلید.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/GetAccountInfo',
                    ['apiKey' => config('services.payam_resan.key')]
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

        $this->line("اعتبار: {$result['credit']} ریال");
        foreach ($result['availableSenders'] as $line) {
            $this->line("خط: $line");
        }

        return self::SUCCESS;
    }
}
// docs:end
