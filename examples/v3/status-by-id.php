<?php

/**
 * StatusById - وضعیت پیامک با شناسه‌هایی که متد ارسال برگردانده است.
 *
 * دسته‌ای بپرسید، نه یکی‌یکی. فاصله استعلام‌ها را هم کمتر از چند دقیقه
 * نگذارید، وگرنه به خطای ۲۰ می‌خورید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanStatusById.php و اجرا کنید:
 *
 *   php artisan payam-resan:status-by-id
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanStatusById extends Command
{
    protected $signature = 'payam-resan:status-by-id';

    protected $description = 'وضعیت پیامک با شناسه سامانه';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/StatusById', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'Ids' => [9903211, 9903212],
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

        // شرط را روی StatusCode بگذارید، نه روی متن Status. کدهای ۰، ۱، ۲، ۳
        // و ۱۰ یعنی هنوز در راه است و باید بعداً دوباره بپرسید، نه اینکه
        // دوباره بفرستید.
        $pending = [0, 1, 2, 3, 10];

        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        foreach ($result as $message) {
            $again = in_array($message['StatusCode'], $pending, true) ? ' (بعداً دوباره بپرسید)' : '';
            $this->line("{$message['Id']}: {$message['Status']}$again");
        }

        return self::SUCCESS;
    }
}
// docs:end
