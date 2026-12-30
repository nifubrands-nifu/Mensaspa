# One-patch delivery report — receipt branding and cloud printer bridge

## Fixes
- Receipt template save no longer rejects an omitted logo-image mode; it preserves the saved mode/default. The settings editor now submits the mode field, removing the form/controller mismatch.
- Receipt preview now renders the configured logo using the same URL normalization and configured branding fallback order as the receipt itself, and the preview's Show logo checkbox toggles the image.
- Actual receipt HTML and thermal receipt logo selection resolve `receipt_brand_logo`, `spa_logo`, `booking_brand_logo`, then `feedback_brand_logo` consistently.
- Existing booking and feedback views use `brand_image_url()` to normalize `/storage/...`, relative storage paths and full URLs. Portal branding cards render the stored uploaded image URL for immediate preview.
- Added a persistent printer bridge queue table and authenticated HTTPS polling/acknowledgement endpoints. POS receipt dispatch to Windows spooler/USB/serial-configured local devices now queues the complete ESC/POS payload rather than failing on the cloud server's lack of local printer access.
- Added macOS cloud agent plus a LaunchAgent installer, and Windows cloud agent plus logon Scheduled Task installer. Agents run in the background and reconnect after network errors; no open Terminal window is required for the Mac agent.
- Added setup, security, retry and physical-print limitations documentation.

## Apply
- Deploy the updated project files and run `php artisan migrate`.
- Configure a local-bridge printer with a unique device UID and a strong token (minimum 24 chars), set it active/default, and enter the same UID/token in the relevant workstation agent installer.
- For Mac, select the installed CUPS queue; for Windows, select the exact Windows spooler queue.
- Confirm the MensaSpa cloud site uses HTTPS with a valid certificate.

## Verification performed here
- PHP syntax checks pass for SettingsController, PosController, DeviceManagementController, PrinterBridgeController, routes/web.php and the new migration.
- Python bytecode compilation passes for both cloud agent scripts.
- Source-level check confirms the receipt editor now submits `receipt_logo_image_mode` and preview includes logo and toggle.
- Full Laravel Blade/runtime checks were not possible in this source ZIP because it has no `vendor` directory. No live cloud, Mac/Windows spooler or physical printer test was run.

## Important behavior
A POS response for a local bridge printer says **queued**. The bridge acknowledges submission to the workstation spooler, not physical paper output. If the spooler accepts a job but its acknowledgement is lost, a retry may produce a duplicate; payment remains recorded and is not reversed by print failure. Network ESC/POS remains direct cloud dispatch. Direct serial port byte output is not yet implemented by these agents; serial printer records use the configured workstation spool queue as their target.
