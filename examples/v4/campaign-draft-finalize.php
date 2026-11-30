<?php

/**
 * ‏campaign/draft/finalize - نهایی‌سازی پیش‌نویس.
 *
 * این متد ارسال را نهایی می‌کند؛ برخلاف submit، خطا پیش‌نویس را حذف نمی‌کند.
 * ‏campaignId را از پاسخ ساخت پیش‌نویس بگیرید و ابتدا هزینه و issues را بررسی کنید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignDraftFinalize.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-draft-finalize
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignDraftFinalize extends Command
{
    protected $signature = 'payam-resan:v4:campaign-draft-finalize';

    protected $description = 'نهایی‌سازی پیش‌نویس.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/draft/finalize',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        // شناسه دریافتی از campaign/draft یا campaign/submit، به‌صورت رشته.
                        // شناسه کمپین واقعی را از پاسخ ساخت پیش‌نویس یا ثبت کمپین جایگزین کنید.
                        'campaignId' => '520000000000000001',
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

        $this->line("کمپین: {$result['campaignId']}");
        $this->line("وضعیت: {$result['status']} — {$result['statusTitle']}");
        // ‏null در پاسخ نهایی‌سازی لزوماً زمان ارسال را مشخص نمی‌کند؛ وضعیت را هم بررسی کنید.
        $this->line("زمان ارسال: " . ($result['scheduledAt'] ?? 'در پاسخ مشخص نشده'));

        return self::SUCCESS;
    }
}
// docs:end
