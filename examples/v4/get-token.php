<?php

/**
 * ‏GetToken - فهرست قالب‌ها و وضعیت تأیید آن‌ها.
 *
 * این متد توکن ورود تولید نمی‌کند؛ key و textTemplate و status را می‌دهد.
 * در نسخه ۴، وضعیت ۴ یعنی رد قطعی؛ فیلد voiceTemplate در این پاسخ وجود ندارد.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4GetToken.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:get-token
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4GetToken extends Command
{
    protected $signature = 'payam-resan:v4:get-token';

    protected $description = 'فهرست قالب‌ها و وضعیت تأیید آن‌ها.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/GetToken',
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

        foreach ($result as $template) {
            $sendable = $template['status'] === 2 ? 'قابل ارسال' : 'قابل ارسال نیست';
            $this->line("{$template['key']} ($sendable): {$template['textTemplate']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
