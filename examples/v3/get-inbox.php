<?php

/**
 * GetInbox - پیامک‌هایی که کاربران به خطوط حساب شما فرستاده‌اند.
 *
 * این یک استعلام است، نه webhook: سامانه چیزی به سرور شما نمی‌فرستد و
 * باید خودتان دوره‌ای صدایش بزنید. فاصله را کمتر از چند دقیقه نگذارید،
 * وگرنه به خطای ۲۰ می‌خورید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanGetInbox.php و اجرا کنید:
 *
 *   php artisan payam-resan:get-inbox
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanGetInbox extends Command
{
    protected $signature = 'payam-resan:get-inbox';

    protected $description = 'پیامک‌های رسیده به خطوط حساب';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/GetInbox', [
                        'ApiKey' => config('services.payam_resan.key'),
                    ]
                );
        } catch (ConnectionException $e) {
            $this->error('خطای شبکه: ' . $e->getMessage());

            return self::FAILURE;
        }

        // سرویس همیشه HTTP 200 می‌دهد، حتی وقتی درخواست شکست خورده. موفقیت را
        // فقط از فیلد Success بخوانید.
        if (! $response->json('Success')) {
            $this->error("ناموفق. کد {$response->json('ErrorCode')}: {$response->json('Error')}");

            return self::FAILURE;
        }

        foreach ($response->json('Result') as $sms) {
            // نام فیلد فرستنده در خود سرویس Form است، نه From. دنبال From نگردید.
            $this->line("{$sms['Time']}  {$sms['Form']} -> {$sms['To']}: {$sms['Text']}");

            // هر فراخوانی ممکن است پیام‌های قبلی را دوباره بدهد. Id را ذخیره
            // کنید تا یک پیام دو بار پردازش نشود.
        }

        return self::SUCCESS;
    }
}
// docs:end
