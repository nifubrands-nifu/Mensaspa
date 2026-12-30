# MensaSpa device and login branding upgrade

## Implemented in this patch

- Login branding: when `login_brand_background` is set, the left login panel renders as a full-cover image with no text, logo, pattern overlay or caption. The original panel remains the no-image fallback. Admin branding supports upload, replace and remove; replaced/removed public-disk files are cleaned up.
- Printer management: persistent multi-device records, driver/category/connection settings, status, default designation, activation/deactivation, edit/removal, test timestamps and diagnostics. The receipt page can dispatch an order receipt to the active default receipt printer while retaining browser printing as a fallback. ESC/POS TCP/IP performs a real socket dispatch. Unsupported local drivers return explicit local-bridge requirements rather than simulated success.
- Attendance management: persistent ZKTeco device registry, per-device push-token hash, device-user-to-staff mapping, raw punch storage, idempotent unique keys, synchronization history and manual punch review/processing into existing attendance sessions. The clock-in/clock-out direction is explicitly selected by an administrator; it is not guessed from first/last punch order.
- Added admin navigation, permission-protected routes, database migration and deployment documentation.

## Files added

- `app/Http/Controllers/Admin/DeviceManagementController.php`
- `app/Models/PrinterDevice.php`
- `app/Models/AttendanceDevice.php`
- `app/Models/AttendanceDeviceMapping.php`
- `app/Models/AttendanceDevicePunch.php`
- `app/Services/Printing/PrinterDriverInterface.php`
- `app/Services/Printing/NetworkEscPosDriver.php`
- `app/Services/Printing/PrinterDriverRegistry.php`
- `database/migrations/2026_12_29_000001_create_printer_and_zkteco_tables.php`
- `resources/views/admin/devices/printers.blade.php`
- `resources/views/admin/devices/attendance.blade.php`
- `docs-mensaspa-device-integrations.md`

## Existing files updated by this patch

- `app/Http/Controllers/Admin/SettingsController.php`
- `resources/views/auth/login.blade.php`
- `resources/views/admin/settings.blade.php`
- `resources/views/layouts/admin.blade.php`
- `public/css/spa.css`
- `routes/web.php`
- `routes/api.php`

## Verification performed

- PHP syntax checks passed for the added/updated PHP controllers, models, service classes, migration and route files.
- Laravel route collection bootstrapped and the new printer and attendance routes were present.
- Blade compilation passed for the login, settings, printer-management and attendance-management views.

## Verification not possible in this environment

- `php artisan test` could not start: the PHP runtime lacks the `dom`, `mbstring` and `xmlwriter` extensions required by PHPUnit.
- Database migrations were not executed: this runtime has no PDO database driver available. Run the migration against a backed-up MySQL database in the deployment environment.
- No physical printer or ZKTeco terminal was connected. Physical printing and device/firmware compatibility are not verified.

## Hardware and protocol boundaries

- ESC/POS TCP/IP sends bytes to the printer socket. The result is `dispatched`, not physical-print confirmation.
- Browser/PDF printing requires workstation/browser handling. Windows spooler, USB and serial require a trusted local Electron/Windows bridge and are not claimed as working server-side drivers.
- ZKTeco ADMS ingestion currently accepts JSON `records`/`data` arrays containing a device user field (`pin`, `user_id` or `device_user_id`) and a timestamp field (`time` or `timestamp`). ZKTeco model/firmware payloads vary. Configure and test the exact device payload before production. TCP reachability is not a successful ZKTeco handshake; SDK/native pull support requires the matching vendor SDK or a local agent.
- Imported punches remain pending until mapped and manually processed with a selected clock-in or clock-out direction. This avoids blindly converting first/last punches. Validate shift, overnight and multiple-punch scenarios before payroll approval.


## Gift Card M-Pesa STK & POS Redemption (2026-12-30)

- Added wallet M-Pesa STK Push for gift-card purchases, linked to the existing Daraja payment pipeline.
- Gift cards stay non-spendable until the provider callback is independently checked against Daraja status; activation and issue-ledger creation are transaction-safe and callback-idempotent.
- Daraja callback receipt and amount are captured; a confirmed amount mismatch is flagged and blocks gift-card activation pending reconciliation.
- Manual Back Office confirmation cannot bypass an active/successful STK payment. Offline cash/card/bank confirmation remains available for non-STK purchases.
- Added POS Gift Card / Scan tender, authenticated lookup, QR code display in wallet, keyboard-wedge scanner support, partial redemptions, split tender, transaction history, balance checks, expiry checks, row locking, and idempotency keys.
- Added feature tests for verified activation idempotency and partial redemption/replay protection.
- Source validation: PHP syntax lint and Node JS syntax check passed. Laravel feature suite and live Daraja callbacks not run because Composer vendor dependencies, database credentials, and M-Pesa environment credentials/hardware are not present in this upload sandbox.
