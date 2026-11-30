<?php

/**
 * SendTokenMulti - یک قالب، چند گیرنده، مقادیر متفاوت.
 *
 * پارامترها اینجا آرایه‌اند، نه p1 تا p10. درایه اول به {1} می‌نشیند،
 * دومی به {2} و همین‌طور تا آخر: ترتیب از شماره جای‌گاه می‌آید، نه از
 * جایی که در متن قالب دیده می‌شود.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * app/Console/Commands/PayamResanSendTokenMulti.php و اجرا کنید:
 *
 *   php artisan payam-resan:send-token-multi
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanSendTokenMulti extends Command
{
    protected $signature = 'payam-resan:send-token-multi';

    protected $description = 'ارسال یک قالب به چند گیرنده با مقادیر متفاوت';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/api/V3';

        // قالب نمونه: «مرسوله شما از {2} تحویل پست شد. بارکد مرسوله پستی: {1}»
        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/SendTokenMulti', [
                        'ApiKey' => config('services.payam_resan.key'),
                        'TemplateKey' => 'postcode',
                        'Recipients' => [
                            [
                                'Destination' => 9121112222,
                                'UserTraceId' => 1001,
                                'Parameters' => ['BARCODE-AAA', 'شیراز'],
                            ],
                            [
                                'Destination' => 9121113333,
                                'UserTraceId' => 1002,
                                'Parameters' => ['BARCODE-BBB', 'تبریز'],
                            ],
                        ],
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
            $this->line("{$message['UserTraceId']} => {$message['FinalText']}");
        }

        return self::SUCCESS;
    }
}
// docs:end
