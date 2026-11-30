<?php

/**
 * ‏campaign/draft - ساخت پیش‌نویس و برآورد هزینه.
 *
 * این متد چیزی ارسال نمی‌کند؛ برای ارسال باید پیش‌نویس را نهایی کنید.
 * ‏canAfford و readyToSubmit و issues را پیش از نهایی‌سازی بررسی کنید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4CampaignDraft.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:campaign-draft
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4CampaignDraft extends Command
{
    protected $signature = 'payam-resan:v4:campaign-draft';

    protected $description = 'ساخت پیش‌نویس و برآورد هزینه.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/campaign/draft',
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
        $this->line("گیرندگان: {$result['totalRecipients']}، حذف‌شده: {$result['excludedCount']}");
        $this->line("اعتبار لازم: {$result['requiredCredit']}، اعتبار فعلی: {$result['currentCredit']} ریال");
        $this->line("اعتبار کافی: " . ($result['canAfford'] ? 'بله' : 'خیر'));
        $this->line("آماده ثبت: " . ($result['readyToSubmit'] ? 'بله' : 'خیر'));
        foreach ($result['issues'] as $issue) {
            $this->line("نیاز به بررسی: $issue");
        }

        return self::SUCCESS;
    }
}
// docs:end
