<?php

/**
 * ‏phonebook/contacts/remove - حذف مخاطبان یک گروه.
 *
 * شماره‌های mobiles از گروه مشخص‌شده حذف می‌شوند، نه خود گروه.
 * نتیجه removed تعداد مخاطبان حذف‌شده را نشان می‌دهد.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4PhonebookContactsRemove.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:phonebook-contacts-remove
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4PhonebookContactsRemove extends Command
{
    protected $signature = 'payam-resan:v4:phonebook-contacts-remove';

    protected $description = 'حذف مخاطبان یک گروه.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/phonebook/contacts/remove',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        // شناسه گروه واقعی را از پاسخ ساخت یا فهرست گروه‌ها جایگزین کنید.
                        'groupId' => '510000000000000001',
                        'mobiles' => [9121112222],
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

        $this->line("گروه {$result['groupId']}، حذف‌شده: {$result['removed']}");

        return self::SUCCESS;
    }
}
// docs:end
