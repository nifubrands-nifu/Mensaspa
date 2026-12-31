<?php
namespace App\Services\Printing;
use App\Models\PrinterDevice;
use RuntimeException;
class PrinterDriverRegistry { public function resolve(PrinterDevice $d): PrinterDriverInterface {return match($d->driver){'escpos_tcp'=>app(NetworkEscPosDriver::class),'browser','pdf'=>throw new RuntimeException('This driver uses workstation/browser output. It cannot be tested or dispatched by the Laravel server.'),'windows_spooler','usb','serial','mac_cups'=>throw new RuntimeException('This printer uses a local workstation bridge. Test and dispatch it through the MensaSpa bridge agent; server-side printing is not supported.'),default=>throw new RuntimeException('Unsupported printer driver: '.$d->driver)};} }
