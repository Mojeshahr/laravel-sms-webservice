<?php

/**
 * ‏campaign/get - پیشرفت و هزینه خالص کمپین.
 *
 * ‏reducedCredit مبلغ کسرشده منهای مبلغ برگشتی و به ریال است.
 * فهرست گیرندگان فقط پس از recipientsSeeded برابر true آماده دریافت است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignGet.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-get
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignGet extends Command
{
    protected $signature = 'payam-resan:v4:campaign-get';

    protected $description = 'پیشرفت و هزینه خالص کمپین.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/get',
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

        $this->line("کمپین: {$result['campaignId']}، {$result['title']}");
        $this->line("وضعیت: {$result['status']} — {$result['statusTitle']}");
        $this->line("پیشرفت: {$result['processed']} از {$result['total']}" . " ({$result['percent']}٪)");
        $this->line("هزینه خالص: {$result['reducedCredit']} ریال");
        $this->line("گیرندگان آماده‌اند: " . ($result['recipientsSeeded'] ? 'بله' : 'خیر'));
        foreach ($result['statusCounts'] as $count) {
            // این status از جدول گیرندگان کمپین است، نه جدول StatusById.
            $this->line("{$count['status']}: {$count['title']} — {$count['count']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
