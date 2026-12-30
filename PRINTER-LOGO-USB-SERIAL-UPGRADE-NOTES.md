# MensaSpa Receipt Logo and Local Printer Upgrade Notes

## Receipt logo source and rendering
The ESC/POS receipt dispatcher in `app/Http/Controllers/Pos/PosController.php` resolves the receipt logo in this order: `receipt_brand_logo`, `spa_logo`, then `booking_brand_logo`. Portal branding uploads store the spa logo in `storage/app/public/spa-branding/` and save its public path as `/storage/spa-branding/...`; the print conversion normalizes that path to the public disk file. Missing/invalid configured files, external URLs, image decode failures, and absent GD now produce actionable exceptions surfaced to POS and recorded in `printer_devices.last_test_message`.

Logo raster output is sized against the selected 58mm/80mm paper width. Receipt Template Editor now exposes:
- `raster`: ESC/POS GS v 0 raster bit image (modern compatible firmware)
- `legacy`: ESC * 24-dot column bit image (older firmware)

For logos, enable PHP GD (`ext-gd`). Upload a PNG/JPG/WebP with a high-contrast logo, test both image modes on the target printer, and confirm actual output. Printer firmware and clone implementations differ.

## USB / Windows queue and Serial / COM
Printer Setup now saves a selected Windows queue name for USB/Windows spooler devices and serial port plus baud/data/parity/stop settings for serial devices. The local Windows bridge must run on the POS workstation, with `MENSA_SPA_ALLOWED_ORIGIN` set to the exact trusted MensaSpa origin. Serial bridge test endpoint `/serial-test` writes ESC/POS test bytes directly to the configured COM port. Windows USB printer queue test uses Windows PrintManagement/Out-Printer queue submission.

Important architecture boundary: a Laravel server hosted remotely cannot open a USB or COM device physically attached to the cashier's PC. Actual local silent ESC/POS receipt payload dispatch for those devices must happen through the installed trusted Electron/Windows bridge (IPC or localhost bridge) on the POS workstation. Queue test submission is not physical-print confirmation. Do not expose the bridge publicly, allow arbitrary printer names/commands, or broaden its origin allowlist.

## TCP/IP
ESC/POS TCP/IP continues to dispatch raw receipt bytes directly from Laravel to the printer host/port (commonly 9100). Successful socket write means data was dispatched, not that the printer physically produced paper.

## Diagnostics
The POS response and device diagnostic fields report logo path, GD, decoding, connection, and write failures. On successful dispatch the message explicitly avoids claiming physical output confirmation.

## Test checklist
1. Upload spa logo in Back Office → Tools → Portal branding.
2. Check receipt preview and `receipt_show_logo` in Receipt Template Editor.
3. Configure an active default receipt printer and set paper width.
4. Test with raster mode; then legacy mode if unsupported.
5. Confirm logo, QR codes, text, and cutter separately on actual model.
6. For USB/COM, run bridge locally and verify the exact printer queue/port; then complete Electron bridge receipt dispatch before production use.
