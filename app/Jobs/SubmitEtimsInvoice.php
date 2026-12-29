<?php

namespace App\Jobs;

use App\Models\EtimsInvoice;
use App\Services\Etims\EtimsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SubmitEtimsInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $invoiceId) {}

    public function handle(EtimsService $etims): void
    {
        if ($inv = EtimsInvoice::find($this->invoiceId)) {
            $etims->submit($inv);
        }
    }
}
