<?php

/**
 * SendTokenSingleConcatParam با GET - پارامترهای قالب در رشته p داخل نشانی.
 *
 * همان واریانت POST است، با ورودی در query. مقدارهای قالب به ترتیب
 * جای‌گاه و با جداکننده ; در رشته p قرار می‌گیرند.
 * برای محیط عملیاتی POST را ترجیح بدهید: در GET کلید حساب و مقادیر
 * قالب داخل نشانی و لاگ وب‌سرور می‌نشینند.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendTokenSingleConcatParamGet.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-token-single-concat-param-get
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendTokenSingleConcatParamGet extends Command
{
    protected $signature = 'payam-resan:send-token-single-concat-param-get';

    protected $description = 'ارسال قالب با GET و پارامترهای جداشده با نقطه‌ویرگول';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        try {
            // آرگومان دوم get رشته p، از جمله ; و متن فارسی، را دقیقاً یک بار encode می‌کند.
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    $baseUrl . '/SendTokenSingleConcatParam', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'TemplateKey' => 'postcode',
                        'Destination' => 9121112222,

                        // قالب نمونه: «مرسوله شما از {2} تحویل پست شد. بارکد مرسوله پستی: {1}».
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
            $this->line("شناسه {$message['Id']}، متن نهایی: {$message['FinalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
