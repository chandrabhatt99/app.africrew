<?php

namespace App\Services\Sms\Contracts;

interface SmsGatewayInterface
{
    /**
     * Send an SMS message to a recipient.
     *
     * @param string $to Recipient phone number (E.164 format: +254XXXXXXXXX)
     * @param string $message Plain text message body
     * @return array [
     *     'success' => bool,
     *     'message_id' => string|null,
     *     'cost' => float|null,
     *     'currency' => string,
     *     'error' => string|null
     * ]
     */
    public function send(string $to, string $message): array;
}
