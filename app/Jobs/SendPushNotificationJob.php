<?php

namespace App\Jobs;

use App\Services\FirebasePushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * @param  array<string, scalar|null>  $data
     */
    public function __construct(
        public string $ownerType,
        public int $ownerId,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function handle(FirebasePushService $pushService): void
    {
        $pushService->sendNowToOwner(
            ownerType: $this->ownerType,
            ownerId: $this->ownerId,
            title: $this->title,
            body: $this->body,
            data: $this->data,
        );
    }
}
