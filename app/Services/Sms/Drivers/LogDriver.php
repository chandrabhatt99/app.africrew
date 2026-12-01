<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Log;

class LogDriver implements SmsGatewayInterface
{
    public function send(string $to, string $message): array
    {
        Log::channel(config('sms.providers.log.channel', 'stack'))->info("[SMS LOG DISPATCH] To: {$to} | Message: {$message}");

        return [
            'success' => true,
            'message_id' => 'LOG-' . uniqid(),
            'cost' => 0.0,
            'currency' => 'KES',
            'error' => null,
        ];
    }
}
