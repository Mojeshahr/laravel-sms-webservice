<?php

/**
 * SendTokenSingle با GET - همان ارسال قالب، با ورودی در نشانی.
 *
 * برای آزمایش دستی مناسب است، برای محیط عملیاتی نه: در GET هم کلید
 * حساب و هم مقدار رمز یک‌بارمصرف داخل نشانی می‌نشینند و در لاگ
 * وب‌سرور و هدر Referer ثبت می‌شوند. واریانت POST را بردارید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendTokenSingleGet.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-token-single-get
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendTokenSingleGet extends Command
{
    protected $signature = 'payam-resan:send-token-single-get';

    protected $description = 'ارسال قالب به یک شماره با GET';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    $baseUrl . '/SendTokenSingle', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'TemplateKey' => 'verifycode',
                        'Destination' => 9121112222,
                        'p1' => '123456',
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
            $this->line("شناسه {$message['Id']}، متن نهایی: {$message['FinalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
