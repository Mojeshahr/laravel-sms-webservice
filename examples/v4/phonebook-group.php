<?php

/**
 * ‏phonebook/group - ساخت گروه دفترچه تلفن.
 *
 * نام گروه الزامی است. groupId پاسخ را برای متدهای مخاطبان نگه دارید.
 * ساخت گروه چیزی ارسال نمی‌کند؛ کلید باید مجوز Phonebook داشته باشد.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4PhonebookGroup.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:phonebook-group
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4PhonebookGroup extends Command
{
    protected $signature = 'payam-resan:v4:phonebook-group';

    protected $description = 'ساخت گروه دفترچه تلفن.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/phonebook/group',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'name' => 'مشتریان نمونه',
                        'note' => 'نمونه اتصال Laravel',
                        'iconKey' => null,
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

        $this->line("شناسه گروه: {$result['groupId']}");

        return self::SUCCESS;
    }
}
// docs:end
