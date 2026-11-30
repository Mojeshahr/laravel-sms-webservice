<?php

/**
 * ‏SendVoiceOtp - خواندن کد با تماس صوتی.
 *
 * شماره ثابت هم پذیرفته می‌شود. repeat برابر true کد را دوباره می‌خواند
 * و هزینه تماس بیشتر می‌شود؛ parts در پاسخ تعداد پالس قابل پرداخت است.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4SendVoiceOtp.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:send-voice-otp
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4SendVoiceOtp extends Command
{
    protected $signature = 'payam-resan:v4:send-voice-otp';

    protected $description = 'خواندن کد با تماس صوتی.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendVoiceOtp',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'destination' => 9121112222,
                        'code' => '123456',
                        'userTraceId' => '1001',
                        'repeat' => false,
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
