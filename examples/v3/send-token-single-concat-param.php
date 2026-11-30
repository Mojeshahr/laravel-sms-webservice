<?php

/**
 * SendTokenSingleConcatParam - ارسال قالب با پارامترها در یک رشته.
 *
 * همان ارسال قالب به یک شماره است، ولی به‌جای p1 تا p10، مقدارها را
 * به ترتیب جای‌گاه در رشته p و با جداکننده ; می‌فرستید.
 * برای محیط عملیاتی این واریانت POST را به GET ترجیح بدهید تا کلید
 * حساب و مقادیر قالب داخل نشانی و لاگ وب‌سرور نروند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendTokenSingleConcatParam.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-token-single-concat-param
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendTokenSingleConcatParam extends Command
{
    protected $signature = 'payam-resan:send-token-single-concat-param';

    protected $description = 'ارسال قالب به یک شماره با پارامترهای جداشده با نقطه‌ویرگول';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendTokenSingleConcatParam', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'TemplateKey' => 'postcode',
                        'Destination' => 9121112222,

                        // قالب نمونه: «مرسوله شما از {2} تحویل پست شد. بارکد مرسوله پستی: {1}».
                        // مقدار اول برای {1} است و مقدار دوم برای {2}، نه ترتیب ظاهرشان در متن.
                        'p' => 'BARCODE-AAA;شیراز',
                    ]
                );
        } catch (ConnectionException $e) {
            $this->error('خطای شبکه: ' . $e->getMessage());

            return self::FAILURE;
        }

        // پاسخ HTTP 200 هم می‌تواند ناموفق باشد. موفقیت را از فیلد Success بخوانید.
        if (! is_bool($response->json('Success'))) {
            $this->error('ساختار پاسخ وب‌سرویس معتبر نیست.');

            return self::FAILURE;
        }

        if (!$response->json('Success')) {
            $this->error("ناموفق. کد {$response->json('ErrorCode')}: {$response->json('Error')}");

            return self::FAILURE;
        }

        $result = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING)['Result'];

        foreach ($result as $message) {
            $this->line("شناسه {$message['Id']} از خط {$message['Sender']}");
            $this->line("متن نهایی: {$message['FinalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
