<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AfricasTalkingDriver implements SmsGatewayInterface
{
    protected string $username;
    protected string $apiKey;
    protected ?string $senderId;
    protected string $endpoint;

    public function __construct()
    {
        $this->username = config('sms.providers.africastalking.username', 'africrew');
        $this->apiKey = config('sms.providers.africastalking.api_key', '');
        $this->senderId = config('sms.providers.africastalking.from') ?: 'AFRICREW';

        $this->endpoint = ($this->username === 'sandbox')
            ? 'https://api.sandbox.africastalking.com/version1/messaging'
            : 'https://api.africastalking.com/version1/messaging';
    }

    public function send(string $to, string $message): array
    {
        // Graceful fallback if API key is not yet provided in .env
        if (empty($this->apiKey)) {
            Log::warning("[AfricasTalking] AT_API_KEY is not configured in .env. Logging simulated SMS to {$to}: {$message}");
            return [
                'success' => true,
                'message_id' => 'AT-SIMULATED-' . uniqid(),
                'cost' => 0.80,
                'currency' => 'KES',
                'error' => 'Simulated: AT_API_KEY missing in .env',
            ];
        }

        try {
            $payload = [
                'username' => $this->username,
                'to' => $to,
                'message' => $message,
            ];

            if (!empty($this->senderId) && $this->username !== 'sandbox') {
                $payload['from'] = $this->senderId;
            }

            $response = Http::asForm()
                ->withHeaders([
                    'apiKey' => $this->apiKey,
                    'Accept' => 'application/json',
                ])
                ->timeout(12)
                ->post($this->endpoint, $payload);

            if (!$response->successful()) {
                Log::error("[AfricasTalking] HTTP Error: " . $response->status() . " Body: " . $response->body());
                return [
                    'success' => false,
                    'message_id' => null,
                    'cost' => null,
                    'currency' => 'KES',
                    'error' => "HTTP {$response->status()}: " . $response->body(),
                ];
            }

            $data = $response->json();
            $recipients = $data['SMSMessageData']['Recipients'] ?? [];

            if (!empty($recipients)) {
                $recipient = $recipients[0];
                $status = strtolower($recipient['status'] ?? '');
                $isSuccess = in_array($status, ['success', 'sent']);

                // Parse cost e.g. "KES 0.8000"
                $rawCost = $recipient['cost'] ?? '0';
                $cost = (float) filter_var($rawCost, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

                return [
                    'success' => $isSuccess,
                    'message_id' => $recipient['messageId'] ?? null,
                    'cost' => $cost,
                    'currency' => 'KES',
                    'error' => $isSuccess ? null : ($recipient['status'] ?? 'Unknown dispatch error'),
                ];
            }

            $overallMsg = $data['SMSMessageData']['Message'] ?? 'No recipients returned by gateway';
            return [
                'success' => false,
                'message_id' => null,
                'cost' => null,
                'currency' => 'KES',
                'error' => $overallMsg,
            ];
        } catch (\Throwable $e) {
            Log::error("[AfricasTalking] Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message_id' => null,
                'cost' => null,
                'currency' => 'KES',
                'error' => $e->getMessage(),
            ];
        }
    }
}
