<?php

/**
 * ‏phonebook/group-with-contacts - ساخت گروه همراه مخاطبان.
 *
 * شماره نامعتبر کل درخواست را رد می‌کند و شماره تکراری یک بار ذخیره می‌شود.
 * تعداد ردیف‌ها، تعداد درج‌شده و خطاهای ردیف‌ها را هم بررسی کنید.
 *
 * این فایل یک دستور آرتیسان است. کپی کنید به
 * ‏app/Console/Commands/PayamResanV4PhonebookGroupWithContacts.php و اجرا کنید:
 *
 *   php artisan payam-resan:v4:phonebook-group-with-contacts
 */

declare(strict_types=1);

// docs:start
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PayamResanV4PhonebookGroupWithContacts extends Command
{
    protected $signature = 'payam-resan:v4:phonebook-group-with-contacts';

    protected $description = 'ساخت گروه همراه مخاطبان.';

    public function handle(): int
    {
        $baseUrl = 'https://www.payam-resan.com/uapi/v4';

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post(
                    $baseUrl . '/phonebook/group-with-contacts',
                    [
                        'apiKey' => config('services.payam_resan.key'),
                        'name' => 'مشتریان نمونه',
                        'contacts' => [
                            ['mobile' => 9121112222, 'firstName' => 'علی', 'lastName' => 'احمدی'],
                        ],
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
        $this->line("ردیف‌ها: {$result['totalRows']}، درج‌شده: {$result['inserted']}");
        foreach ($result['errors'] as $row) {
            $this->line("ردیف {$row['index']}: {$row['title']} — " . implode('، ', $row['problems']));
        }
        if (! empty($result['errors'])) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
// docs:end
