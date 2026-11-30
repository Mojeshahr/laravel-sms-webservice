<?php

/**
 * ‏campaign/search - جست‌وجوی کمپین‌های API.
 *
 * از جدید به قدیم، با فیلتر عنوان، یادداشت، وضعیت یا زمان ایجاد جست‌وجو کنید.
 * صفحه‌بندی از ۱ شروع می‌شود؛ اندازه صفحه را سرور تعیین می‌کند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignSearch.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-search
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignSearch extends Command
{
    protected $signature = 'payam-resan:v4:campaign-search';

    protected $description = 'جست‌وجوی کمپین‌های API.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/search',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'titleContains' => null,
                        'noteContains' => null,
                        // ‏null یعنی همه؛ ۱ در جریان، ۲ نیازمند بررسی، ۳ پایان‌یافته.
                        'state' => null,
                        // وقت تهران با قالب YYYY-MM-DDTHH:mm:ss، بدون Z یا offset.
                        'createdFrom' => null,
                        'createdTo' => null,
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
        foreach ($result['items'] as $campaign) {
            $this->line("{$campaign['campaignId']}: {$campaign['title']} — {$campaign['statusTitle']}");
        }
        // برای صفحه بعد page را زیاد کنید؛ از totalPages جلوتر نروید.

        return self::SUCCESS;
    }
}
// docs:end
