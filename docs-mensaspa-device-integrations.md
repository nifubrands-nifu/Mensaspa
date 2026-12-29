# MensaSpa device integrations – deployment notes

## Login image branding

`login_brand_background` is the login panel image setting. When populated, the left panel renders only the image with `cover`; when empty, the original content panel is rendered. Upload and remove the image from Admin → Tools → Portal branding. The public disk must be web-accessible (`php artisan storage:link`) and writable by the PHP process. On a tenant deployment, ensure each tenant's storage disk resolves to its own public storage namespace.

## Printer device management

Admin → Tools → Printer devices stores multiple printer devices. The receipt page also exposes a separate “Send to default receipt printer” action that dispatches the current order receipt to the active default receipt-category printer; browser printing remains available as a fallback. Implemented direct driver: **ESC/POS over TCP/IP**. The test sends real ESC/POS bytes to the configured host and port. A successful result means bytes were dispatched to the TCP socket; it does not confirm paper output because typical ESC/POS TCP printers do not return physical-print acknowledgements.

Browser and PDF drivers are declarations for workstation/browser output and cannot be dispatched by this server controller. Windows spooler, USB and serial entries are reserved for a trusted local Electron/Windows bridge; they deliberately return an explicit unsupported-environment diagnostic rather than fake success. A future bridge should authenticate local clients, validate device IDs, expose a narrow print-job API, and report queued/dispatched/driver-accepted states separately.

## ZKTeco attendance

The current implementation provides device registration, per-device ADMS push tokens, raw punch ingestion, unique punch deduplication, employee mapping, sync logs, TCP reachability tests and manual processing into the existing `attendance_sessions` table. Configure a compatible ZKTeco terminal's ADMS/push server URL as `https://YOUR_HOST/api/attendance/zkteco/{DEVICE_TOKEN}` and map the device's user PIN to a MensaSpa employee. The token is shown once at registration; store it securely. Use HTTPS.

**Model/firmware caveat:** ZKTeco products differ in push payloads, ADMS versions, authentication and clock formats. The endpoint currently accepts JSON `records` (or `data`) arrays with `pin`/`user_id`/`device_user_id` and `time`/`timestamp` fields. Confirm the exact terminal's push protocol and payload before production rollout; adapt the parser for that model. TCP reachability is not a successful ZKTeco protocol handshake. Pull-mode TCP and vendor SDK support are not claimed as implemented; those require the exact model/firmware SDK or a local Windows agent.

Imported punches are retained as raw records and are not automatically converted to sessions. A mapped punch can be manually processed: if no open session exists it creates clock-in; otherwise it closes the current open session. This is an explicit first-pass workflow, not an intelligent shift classifier. Check overnight shifts, multiple breaks/punches and anomalies before payroll approval. Manual attendance remains unchanged.

## Install / verify

1. Back up the database and project.
2. Deploy the patch and run `composer install` if needed.
3. Run `php artisan migrate --force`.
4. Run `php artisan storage:link` if not already configured.
5. Ensure `APP_URL`, `APP_TIMEZONE`, HTTPS and storage permissions are correct.
6. Assign `settings.manage` and `attendance.manage` to the appropriate administrator roles.
7. Register printers and attendance devices, then test only against actual hardware.
8. Configure the device's ADMS push URL and verify received punches and user mappings.
9. Run `php artisan test`.

## Engineering boundaries

No real ZKTeco hardware or printer was available in this build environment. The TCP printer driver and ADMS ingestion code were syntax-checked and exercised only at application level; physical print, terminal firmware compatibility and end-to-end device-to-payroll behaviour remain hardware acceptance tests. No false hardware verification is claimed.
