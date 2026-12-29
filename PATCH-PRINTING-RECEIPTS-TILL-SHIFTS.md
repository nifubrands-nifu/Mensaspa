# MensaSpa major patch — printing, receipts and till accountability

## Included

1. Windows local printer bridge retained and extended with bounded plain-text receipt submission.
2. macOS CUPS/AirPrint local bridge added (`tools/mac-printer-bridge`). Both bridges support printer discovery and test jobs, bind to loopback and enforce the exact MensaSpa browser origin.
3. Printer Setup can register Windows or macOS workstation spooler printers and discover installed queues.
4. Receipt template settings now include logo visibility, header alignment, tax PIN visibility, paper width and an editable token template. Upload the spa logo in Admin → Settings → Spa portal branding. Browser print renders the logo and styled receipt on Windows and macOS.
5. POS ticket creation and payment require an open till shift. Auto-opening a shift on the first payment is disabled by the service rule.
6. Closing a shift allocates outstanding balances on open/held tickets to the assigned therapist/staff member; when no single staff member is assigned, the cashier is charged. Cash reconciliation shortages are charged to the cashier responsible for the shift. Staff deductions are stored as staff adjustments with shift/order references, unique source keys and audit events.
7. Pending gateway payments still block shift close until their outcome is resolved; this avoids charging staff for a payment that may still complete.

## Upgrade

Back up the database and project first. Replace the project files with this build, then from the Laravel project root run:

```bash
php artisan migrate
php artisan optimize:clear
php artisan route:list
```

Ensure `storage:link` has been run if it has not already, so uploaded receipt logos under the public storage disk render.

## Windows workstation

1. Install the printer in Windows and confirm it appears under Printers & scanners.
2. Open MensaSpa in that workstation's browser.
3. Run `tools/windows-printer-bridge/Start-MensaSpa-PrinterBridge.bat` and enter the exact site origin (scheme, host and optional port; no path and no trailing slash).
4. In Admin → Tools → Printer Setup choose Windows spooler, discover printers, select the installed printer and save. Send a test job.
5. Open a receipt and use Browser print to print the fully styled receipt with logo.

## macOS / MacBook

1. Add the printer under System Settings → Printers & Scanners and confirm it is available to CUPS.
2. Open MensaSpa in the same MacBook browser.
3. Start `tools/mac-printer-bridge/Start-MensaSpa-PrinterBridge.command` (right-click → Open if macOS asks) and enter the exact site origin.
4. In Admin → Tools → Printer Setup choose macOS printer (CUPS / AirPrint), discover printers, select the installed printer and save. Send a test job.
5. Open a receipt and use Browser print to print the fully styled receipt with logo.

## Receipt output note

The browser receipt is the cross-platform path for the complete design, including the uploaded logo. Local spooler bridge text jobs and generic raw ESC/POS text output do not rasterize a logo; image printing on those paths requires a printer-specific raster profile. The browser print dialog uses the installed Windows/macOS driver and supports logo output.

## Till close rules

- No POS ticket can be opened and no payment can be started without an open shift.
- Unpaid tickets belonging to the closing shift are marked `charged` and their remaining balance is posted once as a deduction to the assigned staff member, or the cashier if there is no single assignee.
- Cash shortage is posted once as a deduction to the shift cashier. Cash overage is recorded in the shift variance but is not charged to staff.
- All deductions remain in Staff → Adjustments / payroll adjustment records with a source key and metadata for traceability.

## Validation performed

- PHP syntax checks passed for changed PHP files.
- Laravel route registration passed (`php artisan route:list`).
- Python syntax check passed for the macOS bridge.
- PHPUnit could not run in the supplied environment because PHP extensions `dom`, `mbstring` and `xmlwriter` are unavailable.
- Physical printer output must be confirmed on the actual Windows/MacBook and printer models; a successful bridge response means a spooler job was accepted, not that paper physically printed.
