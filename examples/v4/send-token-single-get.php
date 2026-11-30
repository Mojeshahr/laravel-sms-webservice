<?php

/**
 * ‏SendTokenSingle - ارسال قالب با GET.
 *
 * در query نام پارامترها P1 تا P10 است، نه p1 تا p10.
 * در محیط عملیاتی POST را ترجیح بدهید تا کلید و کد در نشانی ثبت نشوند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4SendTokenSingleGet.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:send-token-single-get
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4SendTokenSingleGet extends Command
{
    protected $signature = 'payam-resan:v4:send-token-single-get';

    protected $description = 'ارسال قالب با GET.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        // کلید قالب تأییدشده حساب را از GetToken جایگزین کنید.
        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    $baseUrl . '/SendTokenSingle',
                    [
                        'ApiKey' => config('services.payam_resan.key'),
                        'TemplateKey' => 'verifycode',
                        'Destination' => 9121112222,
                        'P1' => '123456',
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

        // شناسه‌های پیام و پی‌گیری رشته‌اند؛ آن‌ها را به عدد تبدیل نکنید.
        foreach ($result as $message) {
            $this->line("{$message['userTraceId']} => شناسه {$message['id']}");
            $this->line("پارت: {$message['parts']}، هزینه: {$message['credit']} ریال");
            $this->line("خط: {$message['sender']}، متن نهایی: {$message['finalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
