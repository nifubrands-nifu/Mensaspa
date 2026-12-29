<?php
namespace App\Services\Printing;
use App\Models\PrinterDevice;
interface PrinterDriverInterface { public function capabilities(): array; public function validate(PrinterDevice $device): void; public function test(PrinterDevice $device): array; public function print(PrinterDevice $device, string $content): array; }
