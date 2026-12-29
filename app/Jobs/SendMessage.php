<?php

namespace App\Jobs;

use App\Services\Comms\CommsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SendMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $messageId) {}

    public function handle(CommsService $comms): void
    {
        $comms->deliver($this->messageId);
    }
}
