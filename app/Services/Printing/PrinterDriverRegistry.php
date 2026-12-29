<?php
namespace App\Services\Printing;
use App\Models\PrinterDevice;
use RuntimeException;
class PrinterDriverRegistry { public function resolve(PrinterDevice $d): PrinterDriverInterface {return match($d->driver){'escpos_tcp'=>app(NetworkEscPosDriver::class),'browser','pdf'=>throw new RuntimeException('This driver uses workstation/browser output. It cannot be tested or dispatched by the Laravel server.'),'windows_spooler','mac_spooler','usb','serial'=>throw new RuntimeException('This driver requires a Windows/Electron local printer bridge, which is not configured on this server.'),default=>throw new RuntimeException('Unsupported printer driver: '.$d->driver)};} }
