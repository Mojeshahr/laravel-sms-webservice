<?php

/**
 * ‏campaign/submit - ساخت و نهایی‌سازی در یک درخواست.
 *
 * این متد ارسال را نهایی می‌کند و در صورت خطا پیش‌نویس ساخته‌شده را حذف می‌کند.
 * اگر اول برآورد هزینه می‌خواهید، campaign/draft را بردارید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignSubmit.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-submit
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignSubmit extends Command
{
    protected $signature = 'payam-resan:v4:campaign-submit';

    protected $description = 'ساخت و نهایی‌سازی در یک درخواست.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/submit',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'title' => 'کمپین نمونه',
                        'note' => 'نمونه اتصال Laravel',
                        'sender' => (int) config('services.payam_resan.sender'),
                        'text' => 'سفارش شما ثبت شد.',

                        // ‏null یعنی فوری؛ برای زمان‌بندی، وقت تهران را بدون Z یا offset بفرستید.
                        'sendTime' => null,
                        'recipients' => [9121112222],

                        // می‌توانید شناسه گروه‌های دفترچه تلفن را هم به این آرایه اضافه کنید.
                        'phoneBookGroupIds' => [],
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
        $this->line("زمان ارسال: " . ($result['scheduledAt'] ?? 'فوری'));

        return self::SUCCESS;
    }
}
// docs:end
