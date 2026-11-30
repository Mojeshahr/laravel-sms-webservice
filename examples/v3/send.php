<?php

/**
 * Send - ساده‌ترین ارسال، یک متن به چند شماره با یک درخواست GET.
 *
 * برای آزمایش سریع خوب است. در محیط عملیاتی SendBulk را بردارید: کلید
 * را از نشانی بیرون می‌برد و برای هر گیرنده شناسه پی‌گیری می‌پذیرد.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSend.php و اجرا کنید:
 *
 *   php artisan payam-resan:send
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSend extends Command
{
    protected $signature = 'payam-resan:send';

    protected $description = 'ارسال یک متن به یک یا چند شماره';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            // آرگومان دوم get را خود لاراول دقیقاً یک بار url-encode می‌کند.
            // اگر متن را پیش از این هم urlencode کنید، پیامک با نویسه‌های
            // %D8 به گوشی می‌رسد.
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    $baseUrl . '/Send', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'Sender' => (int) config('services.payam_resan.sender'),
                        'Text' => 'کد تأیید شما ۱۲۳۴۵۶ است',

                        // رشته جداشده با کاما، نه آرایه. حداکثر ۹۹ شماره.
                        'Recipients' => '9121112222,9121113333',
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

        foreach ($result as $message) {
            $this->line("شناسه {$message['Id']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
