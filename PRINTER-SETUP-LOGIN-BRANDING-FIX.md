# MensaSpa printer setup and login image fix

## What changed

- Added `/admin/printer-setup` as a stable Printer Setup URL and updated the Tools navigation to use it. The existing `/admin/devices/printers` route remains available.
- Added a Windows workstation bridge under `tools/windows-printer-bridge/`.
- Printer Setup can discover printers installed in Windows, save the selected Windows spooler queue to a printer device, and submit a test document to that queue.
- Login branding now resolves the saved image from Laravel's `public` storage disk and serves it through `/login/branding-image`. This avoids depending on the `public/storage` symlink for the login panel image.
- The login photo occupies the entire left panel using `object-fit: cover`; the default text panel remains in place when no valid image is configured.

## Install

1. Back up the project and database.
2. Extract/merge this project over the existing MensaSpa project. Do not replace `.env` or your database.
3. Run:

```bash
php artisan optimize:clear
php artisan route:clear
```

4. Confirm the routes:

```bash
php artisan route:list --path=admin/printer-setup
php artisan route:list --path=login/branding-image
```

5. In **Admin → Tools → Portal branding**, confirm that **Staff login spa image / background** has the uploaded photo selected. If it is not configured, upload the photo there again. The photo files in `storage/app/public/spa-branding/` are retained in this package.

## Windows printer discovery

1. On the Windows workstation where the printer is installed, open the MensaSpa site in a browser.
2. Run `tools/windows-printer-bridge/Start-MensaSpa-PrinterBridge.bat`.
3. Enter the exact browser origin, e.g. `http://mensaspa.test` or `http://127.0.0.1:8000`.
4. Keep the bridge window open.
5. Open **Admin → Tools → Printer Setup**, select **Windows spooler**, click **Discover installed Windows printers**, select the required printer, and save.
6. Use **Test / print** beside that device to submit a test document to the Windows spooler.

The bridge binds only to `127.0.0.1`, checks the exact allowed browser origin, and exposes only printer listing and a fixed test-document operation. The test confirms spooler submission, not physical output.

## Current limitation

Windows printer discovery, selection, persistence and workstation-side test submission are implemented. The existing POS receipt dispatch service still directly dispatches ESC/POS TCP devices; routing POS receipts through the selected Windows spooler queue requires the separate browser/Electron print-job delivery path and is not claimed as completed by this patch.
