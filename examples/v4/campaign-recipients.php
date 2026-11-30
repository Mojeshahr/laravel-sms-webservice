<?php

/**
 * ‏campaign/recipients - گیرندگان و وضعیت هر کدام.
 *
 * پس از recipientsSeeded برابر true در campaign/get این متد را اجرا کنید.
 * وضعیت گیرنده کمپین با StatusById فرق دارد؛ null یعنی هنوز ارسال نشده است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignRecipients.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-recipients
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignRecipients extends Command
{
    protected $signature = 'payam-resan:v4:campaign-recipients';

    protected $description = 'گیرندگان و وضعیت هر کدام.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/recipients',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        // شناسه کمپین واقعی را از پاسخ ساخت پیش‌نویس یا ثبت کمپین جایگزین کنید.
                        'campaignId' => '520000000000000001',
                        'page' => 1,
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

        $this->line("صفحه {$result['page']} از {$result['totalPages']}" . "، کل: {$result['totalCount']}");
        foreach ($result['items'] as $recipient) {
            $status = $recipient['status'] === null ? 'هنوز ارسال نشده' : (string) $recipient['status'];
            $this->line(
                "{$recipient['mobile']}: $status — {$recipient['statusTitle']}، {$recipient['reducedCredit']} ریال"
            );
            $this->line("زمان ارسال: " . ($recipient['sentAt'] ?? 'ثبت نشده'));
        }
        // برای صفحه بعد page را زیاد کنید؛ از totalPages جلوتر نروید.

        return self::SUCCESS;
    }
}
// docs:end
