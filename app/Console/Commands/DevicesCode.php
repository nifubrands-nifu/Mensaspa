<?php

namespace App\Console\Commands;

use App\Services\DeviceService;
use Illuminate\Console\Command;

class DevicesCode extends Command
{
    protected $signature = 'devices:code {--kind=full : till, staff, full or display} {--name=First device} {--minutes=30}';

    protected $description = 'Print a pairing code, e.g. for the very first device or when nobody can sign in';

    public function handle(DeviceService $svc): int
    {
        $code = $svc->makeCode((string) $this->option('kind'), (string) $this->option('name'), null, null, (int) $this->option('minutes'));
        $this->info('Pairing code: '.$code.' (valid '.$this->option('minutes').' minutes). Open /pair on the device and enter it.');

        return self::SUCCESS;
    }
}
