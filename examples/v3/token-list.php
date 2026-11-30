<?php

/**
 * TokenList - قالب‌های حساب، با کلید و متن و وضعیت تأییدشان.
 *
 * برای پیدا کردن TemplateKey که متدهای ارسال قالب لازم دارند. این متد
 * هم مثل AccountInfo از بررسی اعتبار معاف است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanTokenList.php و اجرا کنید:
 *
 *   php artisan payam-resan:token-list
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanTokenList extends Command
{
    protected $signature = 'payam-resan:token-list';

    protected $description = 'فهرست قالب‌ها و وضعیت تأییدشان';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/TokenList', [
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

        // فقط قالبی که Status آن ۲ است قابل ارسال است. ۱ یعنی در انتظار بررسی
        // و ۳ یعنی رد شده.
        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        foreach ($result as $template) {
            $sendable = $template['Status'] === 2 ? 'قابل ارسال' : 'قابل ارسال نیست';
            $this->line("{$template['Key']} ($sendable): {$template['TextTemplate']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
