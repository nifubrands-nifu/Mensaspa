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


## Major patch: printing, receipts and till accountability (2026-12-29)

- Added macOS CUPS/AirPrint local printer bridge alongside the Windows spooler bridge. Both bind to loopback and enforce an exact allowed browser origin.
- Added bounded text receipt submission endpoint to the Windows bridge and equivalent macOS print/test endpoints.
- Added macOS printer driver registration and workstation printer discovery/test UI.
- Expanded receipt settings for logo visibility, tax PIN visibility, header alignment and editable text template. Browser receipt output includes the uploaded spa logo. Use browser print for styled/logo receipts; plain-text spooler output does not rasterize images.
- Enforced an open till shift when opening POS tickets or starting payments; automatic shift opening is no longer used.
- On shift close, outstanding open/held tickets are charged to the assigned staff member (or cashier if no single assignee exists). Cash reconciliation shortages are posted as deductions to the shift cashier. Every charge has a unique source key, shift/order reference, metadata and audit log event to prevent duplicate deductions on retried close requests.
- Pending provider payments still block close because their final status is unknown; settle or cancel them first.
- Offline-first functionality remains out of scope.

Validation: PHP syntax and Laravel route registration checked. Full PHPUnit suite could not run in this environment because PHP extensions dom, mbstring and xmlwriter are unavailable. Physical Windows/macOS printer output requires testing on the actual workstation and printer.
