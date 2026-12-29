# MensaSpa receipt, logo and QR printing patch

## Included
- Rebuilt `resources/views/receipt/show.blade.php` to follow the supplied MensaSpa receipt reference: centered brand heading, receipt/date and guest/cashier details, item/staff lines, totals, payments, loyalty points, separate eTIMS and customer-review QR sections, and closing thank-you line.
- Replaced fragile receipt Blade markup with balanced directives; all changed Blade templates compile using Laravel's BladeCompiler.
- Added `brand_image_url()` to normalize uploaded `/storage/...`, relative storage paths and absolute image URLs. Booking, booking confirmation and feedback portal logos now resolve uploaded PNG/JPG/WebP images consistently.
- Added a dedicated Receipt Template Editor in Admin Settings for paper width, footer, logo visibility, eTIMS QR, review QR and automatic dispatch.
- Added ESC/POS native QR commands for both eTIMS and review QR codes. PNG/JPG/WebP logos are rasterized for ESC/POS output when PHP GD is enabled.
- When a configured active default receipt printer uses the `escpos_tcp` driver and auto-print is enabled, the receipt page submits the direct-print request automatically; no new browser window or browser print dialog is opened.

## Important printing boundary
This patch's automatic server-side dispatch supports network ESC/POS receipt printers configured with the `escpos_tcp` driver. Existing `browser`, `pdf`, `windows_spooler`, `usb` and `serial` device records still need a workstation bridge endpoint that accepts the complete rendered receipt payload. This patch does not claim silent local-spooler printing for those driver types. Standard browser JavaScript cannot silently select an operating-system default printer; a trusted local bridge or kiosk-print configuration is required.

## Requirements
- Enable PHP GD on the Laravel server for rasterized logo output on ESC/POS printers.
- Use a printer that supports ESC/POS raster graphics and native QR Code commands (GS ( k).
- Set the intended receipt printer active and default under Tools → Printer Setup; use driver `ESC/POS over TCP/IP` for the automatic dispatch path in this patch.

## Validation
- PHP syntax checks passed for modified PHP files.
- Laravel BladeCompiler compile checks passed for the receipt, booking, feedback and admin settings templates.
- Full `php artisan view:cache` could not run in this build environment because PHP DOM extension is missing (`Class DOMDocument not found`).
- Physical print output still requires validation against the actual printer model, firmware and paper width.
