<?php

/**
 * AccountInfo - اعتبار باقی‌مانده و خطوط فعال حساب.
 *
 * سبک‌ترین متد سرویس و بهترین راه آزمودن کلید: چیزی ارسال نمی‌کند،
 * اعتباری مصرف نمی‌کند، و حتی با اعتبار صفر هم جواب می‌دهد.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanAccountInfo.php و اجرا کنید:
 *
 *   php artisan payam-resan:account-info
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanAccountInfo extends Command
{
    protected $signature = 'payam-resan:account-info';

    protected $description = 'اعتبار باقی‌مانده و خطوط فعال حساب';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/AccountInfo', [
                        'ApiKey' => config('services.payam_resan.key'),
                    ]
                );
        } catch (ConnectionException $e) {
            $this->error('خطای شبکه: ' . $e->getMessage());

            return self::FAILURE;
        }

        // سرویس همیشه HTTP 200 می‌دهد، حتی وقتی درخواست شکست خورده. موفقیت را
        // فقط از فیلد Success بخوانید.
        if (! is_bool($response->json('Success'))) {
            $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

            return self::FAILURE;
        }

        if (! $response->json('Success')) {
            $this->error("ناموفق. کد {$response->json('ErrorCode')}: {$response->json('Error')}");

            return self::FAILURE;
        }

        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        $this->line("اعتبار: {$result['Credit']}");

        // هر کدام از این خطوط می‌تواند Sender متدهای ارسال متن باشد.
        foreach ($result['AvailableSenders'] as $sender) {
            $this->line("خط: $sender");
        }

        return self::SUCCESS;
    }
}
// docs:end
