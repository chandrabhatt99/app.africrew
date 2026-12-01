<?php

namespace App\Jobs;

use App\Models\SmsLog;
use App\Services\SmsNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 20;

    public function __construct(
        public string $phone,
        public string $message,
        public string $stage,
        public ?string $recipientType = null,
        public ?int $recipientId = null,
        public ?string $referenceId = null
    ) {}

    public function handle(): void
    {
        if (!config('sms.enabled', true)) {
            Log::info("[SMS Disabled] Skipped dispatch to {$this->phone}: {$this->message}");
            return;
        }

        $gateway = SmsNotificationService::getDriver();
        $providerName = config('sms.default', 'africastalking');

        $result = $gateway->send($this->phone, $this->message);

        // Record to sms_logs table
        try {
            SmsLog::create([
                'recipient_phone' => $this->phone,
                'recipient_type' => $this->recipientType,
                'recipient_id' => $this->recipientId,
                'stage' => $this->stage,
                'reference_id' => $this->referenceId,
                'message' => $this->message,
                'provider' => $providerName,
                'provider_message_id' => $result['message_id'] ?? null,
                'status' => $result['success'] ? 'sent' : 'failed',
                'cost' => $result['cost'] ?? null,
                'currency' => $result['currency'] ?? 'KES',
                'error_message' => $result['error'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error("[SMS Log Error] Failed to persist sms_log: " . $e->getMessage());
        }

        if (!$result['success']) {
            Log::warning("[SMS Dispatch Failed] To: {$this->phone} | Error: " . ($result['error'] ?? 'Unknown error'));
        }
    }
}
