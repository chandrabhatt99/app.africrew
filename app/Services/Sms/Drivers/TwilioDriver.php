<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioDriver implements SmsGatewayInterface
{
    protected string $sid;
    protected string $token;
    protected string $from;

    public function __construct()
    {
        $this->sid = config('sms.providers.twilio.sid', '');
        $this->token = config('sms.providers.twilio.token', '');
        $this->from = config('sms.providers.twilio.from', '');
    }

    public function send(string $to, string $message): array
    {
        if (empty($this->sid) || empty($this->token)) {
            Log::warning("[Twilio] Credentials missing in .env. Logging simulated SMS to {$to}");
            return [
                'success' => true,
                'message_id' => 'TW-SIMULATED-' . uniqid(),
                'cost' => 0.0,
                'currency' => 'USD',
                'error' => 'Simulated: Twilio credentials missing',
            ];
        }

        try {
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json";

            $response = Http::withBasicAuth($this->sid, $this->token)
                ->asForm()
                ->timeout(12)
                ->post($url, [
                    'To' => $to,
                    'From' => $this->from,
                    'Body' => $message,
                ]);

            $data = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $data['sid'] ?? null,
                    'cost' => isset($data['price']) ? (float) abs((float)$data['price']) : null,
                    'currency' => $data['price_unit'] ?? 'USD',
                    'error' => null,
                ];
            }

            return [
                'success' => false,
                'message_id' => null,
                'cost' => null,
                'currency' => 'USD',
                'error' => $data['message'] ?? 'Twilio API error',
            ];
        } catch (\Throwable $e) {
            Log::error("[Twilio] Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message_id' => null,
                'cost' => null,
                'currency' => 'USD',
                'error' => $e->getMessage(),
            ];
        }
    }
}
